<?php

namespace Tests\Feature;

use App\Console\Commands\ScrapeJobs;
use App\Enums\ScrapeRunStatus;
use App\Filament\Pages\ScraperHealth;
use App\Filament\Widgets\RecentScrapeRuns;
use App\Filament\Widgets\ScraperRunStats;
use App\Models\JobListing;
use App\Models\ScrapeRun;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ScraperHealthTest extends TestCase
{
    use RefreshDatabase;

    private string $outputDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->outputDir = storage_path('framework/testing/scrapes');
        config(['jobscraper.output_dir' => $this->outputDir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->outputDir);

        parent::tearDown();
    }

    /**
     * Fake jobscraper.py: write the given jobs and per-site report where the command asks for them.
     *
     * @param  list<array<string, string>>|null  $jobs  null to write no output at all
     * @param  array<string, array{jobs: int, errors: list<string>}>  $sites
     */
    private function fakeScraper(?array $jobs, array $sites, int $exitCode = 0): void
    {
        Process::fake(function (PendingProcess $process) use ($jobs, $sites, $exitCode) {
            $command = (array) $process->command;
            $option = fn (string $name): string => $command[array_search($name, $command, true) + 1];

            File::put($option('--report'), json_encode(['sites' => $sites, 'unique_jobs' => count($jobs ?? [])]));
            if ($jobs !== null) {
                File::put($option('--out').'.json', json_encode($jobs));
            }

            return Process::result(output: 'done', errorOutput: $jobs === null ? 'Traceback: boom' : '', exitCode: $exitCode);
        });
    }

    /**
     * @return array<string, string>
     */
    private function scrapedRow(string $source, int $number): array
    {
        return [
            'source' => $source, 'title' => "Python Developer {$number}", 'company' => 'Acme',
            'location' => 'Remote', 'url' => "https://{$source}.example/jobs/{$number}",
            'posted' => now()->toDateString(), 'description' => 'Python and Django.',
        ];
    }

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin'));
        $this->signInToAdmin($admin);

        return $admin;
    }

    public function test_a_scrape_records_jobs_per_site_failures_and_import_counts(): void
    {
        $this->fakeScraper(
            [$this->scrapedRow('remoteok', 1), $this->scrapedRow('remoteok', 2), $this->scrapedRow('himalayas', 3)],
            [
                'remoteok' => ['jobs' => 2, 'errors' => []],
                'himalayas' => ['jobs' => 1, 'errors' => []],
                'builtin' => ['jobs' => 0, 'errors' => ['q=python developer: HTTP 403']],
            ],
        );

        $this->artisan('jobs:scrape')->assertSuccessful();

        $run = ScrapeRun::sole();
        $this->assertSame(ScrapeRunStatus::Succeeded, $run->status);
        $this->assertNotNull($run->finished_at);
        $this->assertSame(3, $run->jobs_found);
        $this->assertSame(3, $run->created);
        $this->assertSame(['builtin'], $run->failingSites());
        $this->assertSame(['q=python developer: HTTP 403'], $run->sources['builtin']['errors']);
        $this->assertSame(3, JobListing::count());
        $this->assertSame([], File::glob($this->outputDir.'/*.report'));
    }

    public function test_the_scraper_gets_the_country_sites_and_api_call_limits_from_config(): void
    {
        config([
            'jobscraper.adzuna_countries' => 'in,gb,us',
            'jobscraper.adzuna_max_calls' => 60,
            'jobscraper.jooble_max_calls' => 8,
            'jobscraper.michaelpage_sites' => 'co.in,ae',
        ]);
        $this->fakeScraper([$this->scrapedRow('michaelpage', 1)], ['michaelpage' => ['jobs' => 1, 'errors' => []]]);

        $this->artisan('jobs:scrape')->assertSuccessful();

        Process::assertRan(function (PendingProcess $process): bool {
            $command = (array) $process->command;
            $option = fn (string $name): ?string => $command[array_search($name, $command, true) + 1] ?? null;

            return $option('--adzuna-country') === 'in,gb,us'
                && $option('--adzuna-max-calls') === '60'
                && $option('--jooble-max-calls') === '8'
                && $option('--michaelpage-tld') === 'co.in,ae';
        });
    }

    public function test_a_scrape_without_output_is_recorded_as_failed(): void
    {
        $this->fakeScraper(null, ['remoteok' => ['jobs' => 0, 'errors' => ['timed out']]], exitCode: 2);

        $this->artisan('jobs:scrape')->assertFailed();

        $run = ScrapeRun::sole();
        $this->assertSame(ScrapeRunStatus::Failed, $run->status);
        $this->assertSame(2, $run->exit_code);
        $this->assertStringContainsString('Traceback: boom', $run->error);
        $this->assertSame(['remoteok'], $run->failingSites());
    }

    public function test_the_health_page_lists_jobs_per_site_of_the_last_run_with_failures_first(): void
    {
        $this->actingAsAdmin();
        ScrapeRun::factory()->create(['started_at' => now()->subDays(2), 'sources' => ['oldsite' => ['jobs' => 5, 'errors' => []]]]);
        ScrapeRun::factory()->create([
            'started_at' => now()->subHour(),
            'sources' => [
                'remoteok' => ['jobs' => 120, 'errors' => []],
                'shine' => ['jobs' => 0, 'errors' => []],
                'builtin' => ['jobs' => 0, 'errors' => ['HTTP 403 Forbidden']],
            ],
        ]);

        $this->get(ScraperHealth::getUrl())->assertOk();

        Livewire::test(ScraperHealth::class)
            ->assertCanSeeTableRecords(['builtin', 'shine', 'remoteok'], inOrder: true)
            ->assertCanNotSeeTableRecords(['oldsite'])
            ->assertSee('HTTP 403 Forbidden')
            ->assertSee('No jobs');

        Livewire::test(ScraperRunStats::class)
            ->assertSee('2 of 3')
            ->assertSee('builtin, shine');

        $this->assertSame('2', ScraperHealth::getNavigationBadge());
    }

    public function test_recent_runs_show_why_a_run_failed(): void
    {
        $this->actingAsAdmin();
        $failed = ScrapeRun::factory()->failed('Scraper produced no output (exit code 2).')->create();

        Livewire::test(RecentScrapeRuns::class)
            ->assertCanSeeTableRecords([$failed])
            ->assertSee('Scraper produced no output');
    }

    public function test_the_health_page_works_before_the_first_run(): void
    {
        $this->actingAsAdmin();

        $this->get(ScraperHealth::getUrl())->assertOk()->assertSee('No scrape has run yet');
        $this->assertNull(ScraperHealth::getNavigationBadge());
    }

    public function test_visitors_without_the_admin_role_cannot_open_the_health_page(): void
    {
        $this->actingAs(User::factory()->create())->get(ScraperHealth::getUrl())->assertForbidden();
    }

    public function test_an_admin_can_start_a_scrape_from_the_health_page(): void
    {
        Process::fake();
        $admin = $this->actingAsAdmin();

        Livewire::test(ScraperHealth::class)
            ->assertActionEnabled('runScraper')
            ->callAction('runScraper')
            ->assertNotified('Scrape started');

        $run = ScrapeRun::sole();
        $this->assertSame(ScrapeRunStatus::Queued, $run->status);
        $this->assertTrue($run->requestedBy->is($admin));
        Process::assertRan(fn (PendingProcess $process): bool => str_contains((string) $process->command, 'artisan jobs:scrape --queued')
            && str_ends_with((string) $process->command, '&'));
    }

    public function test_a_scrape_cannot_be_started_while_one_is_queued_or_running(): void
    {
        $this->actingAsAdmin();
        $running = ScrapeRun::factory()->create(['status' => ScrapeRunStatus::Running, 'started_at' => now()->subMinutes(5), 'finished_at' => null]);

        Livewire::test(ScraperHealth::class)->assertActionHidden('runScraper')->assertActionVisible('stopScraper');

        $running->update(['status' => ScrapeRunStatus::Queued]);

        Livewire::test(ScraperHealth::class)->assertActionHidden('runScraper')->assertActionVisible('stopScraper');
    }

    public function test_a_run_left_running_past_the_timeout_does_not_block_a_new_scrape(): void
    {
        $this->actingAsAdmin();
        config(['jobscraper.timeout_seconds' => 3600]);
        ScrapeRun::factory()->create(['status' => ScrapeRunStatus::Running, 'started_at' => now()->subHours(3), 'finished_at' => null]);

        Livewire::test(ScraperHealth::class)->assertActionEnabled('runScraper')->assertActionHidden('stopScraper');
    }

    public function test_the_queued_scrape_runs_and_keeps_who_asked_for_it(): void
    {
        $admin = User::factory()->create(['name' => 'Asha Admin']);
        $run = ScrapeRun::factory()->create([
            'status' => ScrapeRunStatus::Queued, 'requested_by_id' => $admin->id, 'started_at' => now()->subMinutes(2),
            'finished_at' => null, 'sources' => null, 'jobs_found' => 0, 'created' => 0,
        ]);
        $this->fakeScraper([$this->scrapedRow('remoteok', 1)], ['remoteok' => ['jobs' => 1, 'errors' => []]]);

        $this->artisan('jobs:scrape', ['--queued' => true])->assertSuccessful();

        $run->refresh();
        $this->assertSame(ScrapeRunStatus::Succeeded, $run->status);
        $this->assertSame(1, $run->created);
        $this->assertSame(1, ScrapeRun::count());
        $this->assertSame(1, JobListing::count());

        $this->actingAsAdmin();
        Livewire::test(RecentScrapeRuns::class)->assertSee('Asha Admin');
    }

    public function test_checking_for_a_queued_scrape_does_nothing_when_none_was_asked_for(): void
    {
        Process::fake();
        ScrapeRun::factory()->create();

        $this->artisan('jobs:scrape', ['--queued' => true])->assertSuccessful();

        Process::assertNothingRan();
        $this->assertSame(1, ScrapeRun::count());
    }

    public function test_a_scrape_does_not_start_while_another_one_holds_the_lock(): void
    {
        Process::fake();
        $queued = ScrapeRun::factory()->create(['status' => ScrapeRunStatus::Queued, 'finished_at' => null]);
        $lock = Cache::lock(ScrapeJobs::LOCK, 60);
        $lock->get();

        $this->artisan('jobs:scrape')->assertSuccessful();
        $this->artisan('jobs:scrape', ['--queued' => true])->assertSuccessful();

        Process::assertNothingRan();
        $this->assertSame(1, ScrapeRun::count());
        $this->assertSame(ScrapeRunStatus::Queued, $queued->refresh()->status);

        $lock->release();
    }

    public function test_an_admin_can_stop_a_running_scrape(): void
    {
        $this->actingAsAdmin();
        $running = ScrapeRun::factory()->create(['status' => ScrapeRunStatus::Running, 'started_at' => now()->subMinutes(5), 'finished_at' => null]);

        Livewire::test(ScraperHealth::class)
            ->callAction('stopScraper')
            ->assertNotified('Stopping the scrape');

        $this->assertNotNull($running->refresh()->stop_requested_at);
        $this->assertSame(ScrapeRunStatus::Running, $running->status);

        Livewire::test(ScraperHealth::class)->assertActionDisabled('stopScraper');
    }

    public function test_stopping_a_queued_scrape_cancels_it_before_it_starts(): void
    {
        Process::fake();
        $this->actingAsAdmin();
        $queued = ScrapeRun::factory()->create(['status' => ScrapeRunStatus::Queued, 'finished_at' => null]);

        Livewire::test(ScraperHealth::class)
            ->callAction('stopScraper')
            ->assertNotified('Scrape cancelled');

        $this->assertSame(ScrapeRunStatus::Stopped, $queued->refresh()->status);
        $this->assertNotNull($queued->finished_at);

        $this->artisan('jobs:scrape', ['--queued' => true])->assertSuccessful();
        Process::assertNothingRan();
        Livewire::test(ScraperHealth::class)->assertActionVisible('runScraper');
    }

    public function test_the_scraper_process_is_stopped_when_an_admin_asks(): void
    {
        Sleep::fake();
        $admin = User::factory()->create();
        $run = ScrapeRun::factory()->create([
            'status' => ScrapeRunStatus::Queued, 'requested_by_id' => $admin->id, 'finished_at' => null,
            'sources' => null, 'jobs_found' => 0, 'created' => 0,
        ]);
        Process::fake(['*' => Process::describe()->output('Scraping ats ...')->runsFor(iterations: 100)]);
        Sleep::whenFakingSleep(function () use ($run): void {
            $run->newQuery()->whereKey($run->id)->update(['stop_requested_at' => now()]);
        });

        $this->artisan('jobs:scrape', ['--queued' => true])->assertSuccessful();

        $run->refresh();
        $this->assertSame(ScrapeRunStatus::Stopped, $run->status);
        $this->assertSame('Stopped from the admin panel.', $run->error);
        $this->assertNotNull($run->finished_at);
        $this->assertSame(0, JobListing::count());
        Sleep::assertSleptTimes(1);
    }

    public function test_the_daily_scrape_runs_at_half_past_one_india_time_on_a_whole_utc_hour(): void
    {
        $scrape = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_ends_with($event->command, "'artisan' jobs:scrape"));

        $this->assertSame('30 1 * * *', $scrape->expression);
        $this->assertSame('Asia/Kolkata', $scrape->timezone);

        Carbon::setTestNow(Carbon::parse('2026-12-16 20:00:00', 'UTC'));
        $this->assertTrue($scrape->isDue($this->app));

        Carbon::setTestNow(Carbon::parse('2026-12-17 03:00:00', 'UTC'));
        $this->assertFalse($scrape->isDue($this->app));
    }
}
