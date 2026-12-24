<?php

namespace Tests\Feature;

use App\Enums\WorkMode;
use App\Mail\ConfirmAlerts;
use App\Mail\JobAlert;
use App\Models\JobListing;
use App\Models\JobProfile;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AlertConfirmationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_guest_alerts_start_only_after_the_address_is_confirmed(): void
    {
        $this->signUpForAlerts('ada@example.com');
        $profile = JobProfile::sole();
        $job = JobListing::factory()->create(['title' => 'Laravel Developer', 'work_mode' => WorkMode::Remote, 'posted_at' => now()->toDateString()]);
        $job->skills()->attach(Skill::create(['name' => 'Laravel', 'slug' => 'laravel']));

        $this->get(route('profile.done', $profile))->assertSee('One step left');
        $this->artisan('alerts:send daily');
        Mail::assertNotSent(JobAlert::class);

        $link = Mail::sent(ConfirmAlerts::class)->sole()->confirmUrl;
        $this->get($link)->assertOk()->assertSee('Yes, start my alerts');
        $this->assertNull($profile->fresh()->email_confirmed_at);

        $this->post($link)->assertOk()->assertSee('Your job alerts are on');
        $this->artisan('alerts:send daily');
        Mail::assertSent(JobAlert::class, 'ada@example.com');
    }

    public function test_nobody_can_restart_or_change_the_alerts_of_someone_else(): void
    {
        $unsubscribed = JobProfile::factory()->create(['email' => 'left@example.com', 'unsubscribed_at' => now()]);
        $subscribed = JobProfile::factory()->create(['email' => 'stays@example.com', 'alert_frequency' => 'weekly']);

        $this->signUpForAlerts('left@example.com');
        $this->signUpForAlerts('stays@example.com');

        $this->assertSame(0, JobProfile::subscribedTo('daily')->count());
        $this->assertTrue($unsubscribed->fresh()->unsubscribed_at !== null);
        $this->assertSame([$subscribed->id], JobProfile::subscribedTo('weekly')->pluck('id')->all());
    }

    public function test_the_link_only_works_as_sent(): void
    {
        $profile = JobProfile::factory()->unconfirmed()->create();
        $link = URL::temporarySignedRoute('alerts.confirm', now()->addDay(), $profile);

        $this->post(route('alerts.confirm', $profile))->assertForbidden();
        $this->travel(2)->days();
        $this->post($link)->assertForbidden();
    }

    public function test_the_form_cannot_flood_an_inbox_or_use_up_the_daily_emails(): void
    {
        $this->signUpForAlerts('ada@example.com');
        $this->signUpForAlerts('ada@example.com');
        Mail::assertSentCount(1);

        foreach (range(1, 6) as $number) {
            $this->signUpForAlerts("person{$number}@example.com");
        }

        Mail::assertSentCount(4);
    }

    public function test_confirmations_over_the_daily_maximum_wait_for_the_next_day(): void
    {
        config(['jobscraper.confirmations_daily_max' => 1]);
        JobProfile::factory()->unconfirmed()->count(2)->create();

        $this->artisan('alerts:confirm');
        Mail::assertSentCount(1);

        $this->travel(25)->hours();
        $this->artisan('alerts:confirm');
        Mail::assertSentCount(2);
    }

    public function test_a_member_with_a_verified_address_needs_no_second_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.profile.update'), [
            'full_name' => 'Ada', 'city' => 'Pune', 'current_title' => 'Developer', 'experience_years' => 3,
            'desired_job_type' => 'full-time', 'work_mode_preference' => 'remote', 'alert_frequency' => 'daily', 'alerts_consent' => '1',
        ])->assertSessionHasNoErrors();

        Mail::assertNothingSent();
        $this->assertSame(1, JobProfile::subscribedTo('daily')->count());
    }

    public function test_confirming_also_verifies_the_account_with_that_address(): void
    {
        $user = User::factory()->unverified()->create();
        $profile = JobProfile::factory()->unconfirmed()->create(['user_id' => $user->id, 'email' => $user->email]);

        $this->post(URL::temporarySignedRoute('alerts.confirm', now()->addDay(), $profile))->assertOk();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    private function signUpForAlerts(string $email): void
    {
        $this->flushSession();
        $this->post(route('profile.store', 1), ['full_name' => 'Ada Lovelace', 'email' => $email, 'city' => 'Pune']);
        $this->post(route('profile.store', 2), [
            'current_title' => 'Developer', 'experience_years' => 3, 'skills' => ['Laravel'],
            'desired_job_type' => 'full-time', 'work_mode_preference' => 'remote',
        ]);
        $this->post(route('profile.store', 3), ['alert_frequency' => 'daily', 'alerts_consent' => '1', 'privacy' => '1'])
            ->assertSessionHasNoErrors();
    }
}
