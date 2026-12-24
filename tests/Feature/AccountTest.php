<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Models\JobProfile;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function completeProfile(User $user, array $attributes = []): JobProfile
    {
        return JobProfile::factory()->create(['user_id' => $user->id, 'email' => $user->email, ...$attributes]);
    }

    public function test_visitors_can_register_sign_in_and_sign_out(): void
    {
        $this->post('/register', [
            'name' => 'Ada Lovelace', 'email' => 'ada@example.com',
            'password' => 'secret-pass-123', 'password_confirmation' => 'secret-pass-123',
        ])->assertRedirect(route('account.profile'));
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', ['email' => 'ada@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'ada@example.com', 'password' => 'secret-pass-123'])->assertRedirect(route('account.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_registering_never_attaches_someone_elses_guest_profile(): void
    {
        $guest = JobProfile::factory()->create(['email' => 'victim@example.com', 'phone' => '555 0100']);

        $this->post('/register', [
            'name' => 'Mallory', 'email' => 'victim@example.com',
            'password' => 'secret-pass-123', 'password_confirmation' => 'secret-pass-123',
        ]);

        $this->assertNull($guest->fresh()->user_id);
    }

    public function test_account_pages_require_sign_in(): void
    {
        foreach (['account.dashboard', 'account.profile', 'account.saved', 'account.settings'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_signed_in_user_with_a_profile_skips_the_form(): void
    {
        $user = User::factory()->create();
        $this->completeProfile($user);
        $job = JobListing::factory()->create(['apply_url' => 'https://jobs.example.com/x']);

        $this->actingAs($user)->get(route('jobs.apply', $job))
            ->assertOk()
            ->assertSee('Your profile is ready')
            ->assertSee(route('jobs.go', $job), false);

        $this->actingAs($user)->get(route('jobs.go', $job))->assertRedirect('https://jobs.example.com/x');
        $this->assertDatabaseHas('job_clicks', ['job_listing_id' => $job->id, 'user_id' => $user->id]);
    }

    public function test_users_without_a_profile_and_guests_go_through_the_form(): void
    {
        $job = JobListing::factory()->create();

        $this->get(route('jobs.apply', $job))->assertRedirect(route('profile.step', ['step' => 1, 'job' => $job->slug]));
        $this->actingAs(User::factory()->create())->get(route('jobs.apply', $job))
            ->assertRedirect(route('profile.step', ['step' => 1, 'job' => $job->slug]));
    }

    public function test_the_profile_form_is_prefilled_from_the_account(): void
    {
        $user = User::factory()->create();
        $this->completeProfile($user, ['city' => 'Lisbon', 'current_title' => 'Rust Engineer']);

        $this->actingAs($user)->get(route('profile.step', 1))->assertSee('value="Lisbon"', false);
        $this->actingAs($user)->post(route('profile.store', 1), ['full_name' => 'Ada', 'city' => 'Porto', 'email' => 'spoof@example.com']);
        $this->actingAs($user)->get(route('profile.step', 2))->assertSee('value="Rust Engineer"', false);

        $this->assertSame($user->email, session('profile_draft.step1.email'));
    }

    public function test_guest_can_create_an_account_on_the_last_step(): void
    {
        $this->post(route('profile.store', 1), ['full_name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'city' => 'London']);
        $this->post(route('profile.store', 2), [
            'current_title' => 'Engineer', 'experience_years' => 3,
            'desired_job_type' => 'full-time', 'work_mode_preference' => 'remote',
        ]);
        $this->post(route('profile.store', 3), [
            'alert_frequency' => 'never', 'privacy' => '1', 'create_account' => '1', 'password' => 'secret-pass-123',
        ])->assertRedirect();

        $user = User::firstWhere('email', 'ada@example.com');
        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->profile->isComplete());
        $this->assertNull(session('profile_draft.step3.password'));
    }

    public function test_guest_cannot_create_an_account_for_an_email_that_already_has_one(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);
        $this->post(route('profile.store', 1), ['full_name' => 'Ada', 'email' => 'ada@example.com', 'city' => 'London']);
        $this->post(route('profile.store', 2), [
            'current_title' => 'Engineer', 'experience_years' => 3,
            'desired_job_type' => 'full-time', 'work_mode_preference' => 'remote',
        ]);

        $this->post(route('profile.store', 3), [
            'alert_frequency' => 'never', 'privacy' => '1', 'create_account' => '1', 'password' => 'secret-pass-123',
        ])->assertSessionHasErrors('create_account');

        $this->assertGuest();
        $this->assertDatabaseCount('job_profiles', 0);
    }

    public function test_profile_can_be_edited_from_the_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.profile.update'), [
            'full_name' => 'Ada Byron', 'city' => 'London', 'current_title' => 'Data Engineer', 'experience_years' => 5,
            'skills' => ['Python'], 'other_skills' => 'Spark', 'desired_job_type' => 'full-time',
            'work_mode_preference' => 'hybrid', 'alert_frequency' => 'daily', 'alerts_consent' => '1',
        ])->assertRedirect(route('account.profile'));

        $profile = $user->fresh()->profile;
        $this->assertSame(['Python', 'Spark'], $profile->skills);
        $this->assertSame($user->email, $profile->email);
        $this->assertTrue($profile->alerts_consent);
        $this->assertSame('Ada Byron', $user->fresh()->name);
    }

    public function test_jobs_can_be_saved_and_unsaved(): void
    {
        $user = User::factory()->create();
        $job = JobListing::factory()->create();

        $this->post(route('jobs.save', $job))->assertRedirect(route('login'));

        $this->actingAs($user)->postJson(route('jobs.save', $job))->assertJson(['saved' => true, 'count' => 1]);
        $this->actingAs($user)->get(route('account.saved'))->assertSee($job->title);
        $this->actingAs($user)->postJson(route('jobs.save', $job))->assertJson(['saved' => false, 'count' => 0]);
    }

    public function test_password_reset_link_is_sent_without_revealing_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');
        $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_account_can_be_deleted_with_the_password(): void
    {
        $user = User::factory()->create();
        $this->completeProfile($user);

        $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'wrong'])->assertSessionHasErrorsIn('deleteAccount', 'password');
        $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'password'])->assertRedirect(route('home'));

        $this->assertModelMissing($user);
        $this->assertDatabaseCount('job_profiles', 0);
    }

    public function test_only_admins_can_open_the_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin')->assertForbidden();

        $this->artisan('users:make-admin', ['email' => $user->email])->assertSuccessful();
        $this->signInToAdmin($user->fresh());
        $this->get('/admin')->assertOk();
    }
}
