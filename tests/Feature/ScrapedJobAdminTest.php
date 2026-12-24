<?php

namespace Tests\Feature;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\WorkMode;
use App\Filament\Resources\ScrapedJobs\Pages\EditScrapedJob;
use App\Filament\Resources\ScrapedJobs\Pages\ListScrapedJobs;
use App\Models\JobListing;
use App\Models\User;
use App\Services\JobImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ScrapedJobAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin'));
        $this->signInToAdmin($admin);
    }

    /**
     * Import one scraped row and return the job it created.
     *
     * @param  array<string, string>  $overrides
     */
    private function importJob(array $overrides = []): JobListing
    {
        app(JobImporter::class)->import([[
            'source' => 'remoteok', 'title' => 'Backend Engineer', 'company' => 'Acme',
            'location' => 'Berlin, Germany', 'url' => 'https://remoteok.example/jobs/1',
            'posted' => now()->subDay()->toDateString(), 'salary' => '', 'experience' => '',
            'description' => 'Build APIs in Go.', 'job_type' => '', 'tags' => '',
            ...$overrides,
        ]]);

        return JobListing::latest('id')->firstOrFail();
    }

    public function test_admins_see_scraped_jobs_but_not_employer_posts(): void
    {
        $scraped = JobListing::factory()->create();
        $employerPost = JobListing::factory()->directPost()->create();

        Livewire::test(ListScrapedJobs::class)
            ->assertCanSeeTableRecords([$scraped])
            ->assertCanNotSeeTableRecords([$employerPost]);
    }

    public function test_visitors_without_the_admin_role_cannot_open_scraped_jobs(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('filament.admin.resources.scraped-jobs.index'))
            ->assertForbidden();
    }

    public function test_a_hidden_job_leaves_the_site_and_the_scraper_does_not_bring_it_back(): void
    {
        $job = $this->importJob();

        Livewire::test(ListScrapedJobs::class)->callTableAction('hide', $job);

        $this->assertNotNull($job->fresh()->hidden_at);
        $this->assertFalse($job->fresh()->is_active);
        $this->get(route('jobs.show', $job))->assertStatus(410);

        $this->importJob();

        $this->assertFalse($job->fresh()->is_active);
        $this->assertTrue($job->fresh()->last_seen_at->isToday());

        Livewire::test(ListScrapedJobs::class)
            ->filterTable('status', 'hidden')
            ->assertCanSeeTableRecords([$job])
            ->callTableAction('unhide', $job);

        $this->assertNull($job->fresh()->hidden_at);
        $this->assertTrue($job->fresh()->is_active);
    }

    public function test_showing_an_expired_hidden_job_again_keeps_it_expired(): void
    {
        $job = JobListing::factory()->create(['last_seen_at' => now()->subMonth()]);
        $job->hide();

        $job->unhide();

        $this->assertNull($job->fresh()->hidden_at);
        $this->assertFalse($job->fresh()->is_active);
    }

    public function test_hiding_many_jobs_at_once(): void
    {
        $jobs = JobListing::factory()->count(3)->create();

        Livewire::test(ListScrapedJobs::class)->callTableBulkAction('hide', $jobs);

        $this->assertSame(0, JobListing::active()->count());
        $this->assertSame(3, JobListing::whereNotNull('hidden_at')->count());
    }

    public function test_admin_edits_are_kept_when_the_scraper_sees_the_job_again(): void
    {
        $job = $this->importJob();

        Livewire::test(EditScrapedJob::class, ['record' => $job->slug])
            ->fillForm([
                'title' => 'Senior Flutter Developer',
                'company' => 'Acme GmbH',
                'work_mode' => WorkMode::Remote->value,
                'category' => JobCategory::Mobile->value,
                'experience_level' => ExperienceLevel::Senior->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $job->refresh();
        $this->assertNotNull($job->edited_at);
        $this->assertSame('Senior Flutter Developer', $job->title);
        $this->assertSame(7, $job->rank_score);
        $this->assertTrue($job->skills()->where('slug', 'flutter')->exists());

        $this->importJob(['description' => 'Build APIs in Go and Rust.']);

        $job->refresh();
        $this->assertSame('Senior Flutter Developer', $job->title);
        $this->assertSame('Acme GmbH', $job->company);
        $this->assertSame('Build APIs in Go.', $job->description);
        $this->assertTrue($job->is_active);
    }

    public function test_going_back_to_scraped_data_lets_the_next_scrape_overwrite_edits(): void
    {
        $job = $this->importJob();
        $job->update(['title' => 'Edited title', 'edited_at' => now()]);

        Livewire::test(EditScrapedJob::class, ['record' => $job->slug])
            ->callAction('useScrapedData');

        $this->assertNull($job->fresh()->edited_at);

        $this->importJob();

        $this->assertSame('Backend Engineer', $job->fresh()->title);
    }

    public function test_an_edit_needs_a_title_and_a_valid_apply_url(): void
    {
        $job = JobListing::factory()->create();

        Livewire::test(EditScrapedJob::class, ['record' => $job->slug])
            ->fillForm(['title' => '', 'apply_url' => 'not a url'])
            ->call('save')
            ->assertHasFormErrors(['title' => 'required', 'apply_url' => 'url']);
    }
}
