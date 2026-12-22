<?php

namespace Tests\Feature;

use App\Enums\WorkMode;
use App\Mail\JobAlert;
use App\Models\JobListing;
use App\Models\JobProfile;
use App\Models\Skill;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class JobAlertsTest extends TestCase
{
    use RefreshDatabase;

    private function laravelJob(array $attributes = []): JobListing
    {
        $job = JobListing::factory()->create(['work_mode' => WorkMode::Remote, ...$attributes]);
        $job->skills()->attach(Skill::firstOrCreate(['slug' => 'laravel'], ['name' => 'Laravel']));

        return $job;
    }

    public function test_daily_alert_contains_new_matching_jobs_only(): void
    {
        Mail::fake();
        $profile = JobProfile::factory()->create(['alert_frequency' => 'daily', 'skills' => ['Laravel'], 'last_alerted_at' => now()->subDay()]);
        $match = $this->laravelJob(['title' => 'Laravel Developer']);
        $old = $this->laravelJob(['title' => 'Old Laravel Role', 'created_at' => now()->subDays(3)]);
        $onsite = $this->laravelJob(['title' => 'Onsite Laravel Role', 'work_mode' => WorkMode::Onsite]);
        JobListing::factory()->create(['title' => 'Unrelated Nurse', 'work_mode' => WorkMode::Remote]);

        $this->artisan('alerts:send daily')->assertSuccessful();

        Mail::assertSent(JobAlert::class, function (JobAlert $mail) use ($profile, $match) {
            return $mail->hasTo($profile->email) && $mail->jobs->pluck('id')->all() === [$match->id];
        });
        $this->assertNotNull($profile->fresh()->last_alerted_at);
        $this->assertSame(1, $profile->fresh()->alerts_sent);
    }

    public function test_nobody_is_emailed_twice_in_one_period_or_after_unsubscribing(): void
    {
        Mail::fake();
        $this->laravelJob();
        JobProfile::factory()->create(['alert_frequency' => 'daily', 'last_alerted_at' => now()->subHours(3)]);
        JobProfile::factory()->create(['alert_frequency' => 'daily', 'unsubscribed_at' => now()]);
        JobProfile::factory()->create(['alert_frequency' => 'daily', 'alerts_consent' => false]);
        JobProfile::factory()->create(['alert_frequency' => 'weekly']);

        $this->artisan('alerts:send daily')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_one_email_per_address_using_the_newest_profile(): void
    {
        Mail::fake();
        $this->laravelJob();
        JobProfile::factory()->create(['email' => 'ada@example.com', 'alert_frequency' => 'daily', 'created_at' => now()->subDay()]);
        $newest = JobProfile::factory()->create(['email' => 'ada@example.com', 'alert_frequency' => 'daily', 'created_at' => now()->subDay()]);

        $this->artisan('alerts:send daily')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(JobAlert::class, fn (JobAlert $mail) => $mail->profile->is($newest));
        $this->assertSame(2, JobProfile::whereNotNull('last_alerted_at')->count());
    }

    public function test_alerts_go_out_in_batches_until_everyone_has_one(): void
    {
        Mail::fake();
        $this->laravelJob();
        JobProfile::factory()->count(3)->sequence(fn ($sequence) => ['email' => "user{$sequence->index}@example.com"])->create(['alert_frequency' => 'daily']);

        $this->artisan('alerts:send daily --limit=2')->assertSuccessful();
        Mail::assertSentCount(2);

        $this->artisan('alerts:send daily --limit=2')->assertSuccessful();
        Mail::assertSentCount(3);
        $this->assertSame(0, JobProfile::whereNull('last_alerted_at')->count());
    }

    public function test_whoever_waited_longest_is_alerted_first(): void
    {
        Mail::fake();
        $this->laravelJob();
        JobProfile::factory()->create(['email' => 'recent@example.com', 'alert_frequency' => 'daily', 'last_alerted_at' => now()->subDays(2)]);
        JobProfile::factory()->create(['email' => 'waiting@example.com', 'alert_frequency' => 'daily', 'last_alerted_at' => now()->subDays(4)]);

        $this->artisan('alerts:send daily --limit=1')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(JobAlert::class, fn (JobAlert $mail) => $mail->hasTo('waiting@example.com'));
    }

    public function test_daily_cap_counts_every_address_alerted_in_the_last_24_hours(): void
    {
        config(['jobscraper.alerts_daily_max' => 2]);
        Mail::fake();
        $this->laravelJob();
        JobProfile::factory()->create(['email' => 'weekly@example.com', 'alert_frequency' => 'weekly', 'last_alerted_at' => now()->subHours(5)]);
        JobProfile::factory()->count(2)->sequence(['email' => 'one@example.com'], ['email' => 'two@example.com'])->create(['alert_frequency' => 'daily']);

        $this->artisan('alerts:send daily')->assertSuccessful();

        Mail::assertSentCount(1);
    }

    public function test_a_failed_address_is_skipped_for_a_while_and_not_marked_as_alerted(): void
    {
        $this->laravelJob();
        $profile = JobProfile::factory()->create(['alert_frequency' => 'daily']);
        Mail::shouldReceive('to->send')->twice()->andThrow(new RuntimeException('Mailbox unavailable'));

        $this->artisan('alerts:send daily')->assertFailed();
        $this->artisan('alerts:send daily')->assertSuccessful();
        $this->travel(4)->hours();
        $this->artisan('alerts:send daily')->assertFailed();

        $this->assertNull($profile->fresh()->last_alerted_at);
    }

    public function test_the_run_stops_when_the_mail_server_keeps_refusing(): void
    {
        $this->laravelJob();
        JobProfile::factory()->count(5)->sequence(fn ($sequence) => ['email' => "user{$sequence->index}@example.com"])->create(['alert_frequency' => 'daily']);
        Mail::shouldReceive('to->send')->times(3)->andThrow(new RuntimeException('Rate limited'));

        $this->artisan('alerts:send daily')->assertFailed();
    }

    public function test_production_refuses_to_count_undelivered_mail_as_sent(): void
    {
        $this->laravelJob();
        $profile = JobProfile::factory()->create(['alert_frequency' => 'daily']);
        $this->app['env'] = 'production';
        config(['mail.default' => 'log']);

        $this->artisan('alerts:send daily')->expectsOutputToContain('never delivers email')->assertFailed();

        $this->assertNull($profile->fresh()->last_alerted_at);
    }

    #[TestWith(['2026-12-21 08:00', ['weekly', 'daily']])]
    #[TestWith(['2026-12-22 23:00', ['weekly', 'daily']])]
    #[TestWith(['2026-12-23 15:00', ['daily']])]
    #[TestWith(['2026-12-23 07:00', []])]
    public function test_alerts_are_scheduled_hourly_from_the_start_time(string $time, array $expected): void
    {
        $this->travelTo($time);

        // between() remembers the time the schedule was defined, so define it again at the test's time.
        $schedule = new Schedule;
        ScheduleFacade::swap($schedule);
        require base_path('routes/console.php');

        $due = collect($schedule->dueEvents($this->app))
            ->filter(fn (Event $event) => $event->filtersPass($this->app))
            ->map(fn (Event $event) => Str::match('/alerts:send (\w+) --limit=8/', (string) $event->command))
            ->filter()
            ->values();

        $this->assertSame($expected, $due->all());
    }

    public function test_alert_email_renders_jobs_and_unsubscribe_links(): void
    {
        $profile = JobProfile::factory()->create(['full_name' => 'Ada Lovelace']);
        $job = $this->laravelJob(['title' => 'Laravel Developer', 'company' => 'Acme']);

        $mail = new JobAlert($profile, JobListing::whereKey($job->id)->get());

        $mail->assertHasSubject('New match: Laravel Developer at Acme');
        $mail->assertSeeInHtml('Hi Ada');
        $mail->assertSeeInHtml(route('jobs.show', $job));
        $mail->assertSeeInText('Unsubscribe: ');
        $this->assertStringContainsString('One-Click', $mail->headers()->text['List-Unsubscribe-Post']);
    }

    public function test_one_click_unsubscribe_stops_all_profiles_for_the_address(): void
    {
        $profile = JobProfile::factory()->create(['email' => 'ada@example.com']);
        $other = JobProfile::factory()->create(['email' => 'ada@example.com']);
        $url = URL::signedRoute('alerts.unsubscribe', $profile);

        $this->get($url)->assertOk()->assertSee('Stop job alerts?');
        $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertNoContent();

        $this->assertNotNull($profile->fresh()->unsubscribed_at);
        $this->assertNotNull($other->fresh()->unsubscribed_at);
    }

    public function test_unsubscribe_links_must_be_signed(): void
    {
        $profile = JobProfile::factory()->create();

        $this->get(route('alerts.unsubscribe', $profile))->assertForbidden();
        $this->post(route('alerts.unsubscribe', $profile))->assertForbidden();
        $this->assertNull($profile->fresh()->unsubscribed_at);
    }
}
