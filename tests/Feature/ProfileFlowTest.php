<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Models\JobProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_completes_three_steps_and_is_handed_to_the_employer(): void
    {
        $job = JobListing::factory()->create(['apply_url' => 'https://jobs.example.com/apply/123']);

        $this->get(route('profile.step', ['step' => 1, 'job' => $job->slug]))->assertOk()->assertSee($job->company);

        $this->post(route('profile.store', 1), [
            'full_name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'city' => 'London',
        ])->assertRedirect(route('profile.step', 2));

        $this->post(route('profile.store', 2), [
            'current_title' => 'Engineer', 'experience_years' => 5, 'skills' => ['PHP'], 'other_skills' => 'Rust, Go',
            'desired_job_type' => 'full-time', 'work_mode_preference' => 'remote',
        ])->assertRedirect(route('profile.step', 3));

        $response = $this->post(route('profile.store', 3), [
            'alert_frequency' => 'weekly', 'alerts_consent' => '1', 'privacy' => '1',
        ]);

        $profile = JobProfile::sole();
        $response->assertRedirect(route('profile.done', $profile));

        $this->assertSame($job->id, $profile->job_listing_id);
        $this->assertSame(['PHP', 'Rust', 'Go'], $profile->skills);
        $this->assertTrue($profile->alerts_consent);
        $this->assertGreaterThan(0, $profile->pages_viewed);

        $this->get(route('profile.done', $profile))
            ->assertOk()
            ->assertSee(route('jobs.go', $job), false);

        $this->get(route('jobs.go', $job))->assertRedirect('https://jobs.example.com/apply/123');
        $this->assertDatabaseHas('job_clicks', ['job_listing_id' => $job->id, 'job_profile_id' => $profile->id]);
    }

    public function test_steps_cannot_be_skipped(): void
    {
        $this->get(route('profile.step', 3))->assertRedirect(route('profile.step', 1));
        $this->post(route('profile.store', 2), [])->assertRedirect(route('profile.step', 1));
    }

    public function test_alert_emails_need_consent_and_privacy_must_be_accepted(): void
    {
        $this->post(route('profile.store', 1), ['full_name' => 'Ada', 'email' => 'ada@example.com', 'city' => 'London']);
        $this->post(route('profile.store', 2), [
            'current_title' => 'Engineer', 'experience_years' => 1,
            'desired_job_type' => 'contract', 'work_mode_preference' => 'hybrid',
        ]);

        $this->post(route('profile.store', 3), ['alert_frequency' => 'daily'])
            ->assertSessionHasErrors(['alerts_consent', 'privacy']);

        $this->post(route('profile.store', 3), ['alert_frequency' => 'never', 'privacy' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertFalse(JobProfile::sole()->alerts_consent);
    }

    public function test_done_page_is_private_to_the_session_that_created_it(): void
    {
        $profile = JobProfile::factory()->create();

        $this->get(route('profile.done', $profile))->assertNotFound();
    }
}
