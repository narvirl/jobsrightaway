<?php

namespace Tests\Feature;

use App\Enums\WorkMode;
use App\Mail\JobAlert;
use App\Models\JobListing;
use App\Models\JobProfile;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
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
