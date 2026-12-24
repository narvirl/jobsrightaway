<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Models\JobListing;
use App\Models\JobProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AbuseProtectionTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([ReviewStatus::Pending])]
    #[TestWith([ReviewStatus::Rejected])]
    #[TestWith([ReviewStatus::Closed])]
    public function test_the_apply_link_of_a_job_that_is_not_live_goes_nowhere(ReviewStatus $status): void
    {
        $job = JobListing::factory()->directPost()->create(['review_status' => $status, 'apply_url' => 'https://phishing.example/login']);

        $this->get(route('jobs.go', $job))->assertStatus(410)->assertHeaderMissing('Location');
        $this->withHeader('User-Agent', 'Mozilla/5.0 Chrome')->get(route('jobs.go', $job))->assertStatus(410);
    }

    public function test_only_live_jobs_can_be_saved_but_closed_ones_can_be_removed(): void
    {
        $user = User::factory()->create();
        $hidden = JobListing::factory()->directPost()->create();
        $closed = JobListing::factory()->inactive()->create();
        $user->savedJobs()->attach($closed);

        $this->actingAs($user)->post(route('jobs.save', $hidden))->assertStatus(410);
        $this->actingAs($user)->post(route('jobs.save', $closed))->assertRedirect();

        $this->assertSame(0, $user->savedJobs()->count());
    }

    public function test_changing_the_password_signs_out_other_devices(): void
    {
        $user = $this->signedInUser();

        $user->update(['password' => 'another-long-one']);
        $this->app['auth']->forgetGuards();

        $this->get(route('account.dashboard'))->assertRedirect(route('login'));
    }

    public function test_the_device_that_changes_the_password_stays_signed_in(): void
    {
        $this->signedInUser();

        $this->put(route('account.password'), [
            'current_password' => 'password', 'password' => 'another-long-one', 'password_confirmation' => 'another-long-one',
        ])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();

        $this->get(route('account.dashboard'))->assertOk();
    }

    public function test_resetting_the_password_verifies_the_address(): void
    {
        $user = User::factory()->unverified()->create();

        $this->post(route('password.update'), [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'another-long-one', 'password_confirmation' => 'another-long-one',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_leaked_passwords_are_refused(): void
    {
        $this->post('/register', [
            'name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');
    }

    public function test_deleting_an_account_removes_guest_sign_ups_and_closes_job_posts(): void
    {
        $user = User::factory()->create();
        JobProfile::factory()->create(['email' => $user->email]);
        $someoneElse = JobProfile::factory()->create();
        $job = JobListing::factory()->directPost($user)->create(['is_active' => true, 'review_status' => ReviewStatus::Approved]);

        $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'password'])->assertRedirect(route('home'));

        $this->assertSame([$someoneElse->id], JobProfile::pluck('id')->all());
        $this->assertFalse($job->fresh()->isLive());
    }

    public function test_an_account_with_an_unproven_address_cannot_remove_the_sign_ups_of_that_address(): void
    {
        $user = User::factory()->unverified()->create();
        JobProfile::factory()->create(['email' => $user->email]);

        $this->actingAs($user)->delete(route('account.destroy'), ['password' => 'password']);

        $this->assertSame(1, JobProfile::count());
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function malformedAddresses(): array
    {
        return [
            'search suggestions' => ['/search/suggestions?q[]=1', 200],
            'location suggestions' => ['/search/locations?q[]=1', 200],
            'sign-in' => ['/login?return[]=1', 200],
            'profile form' => ['/profile/step/1?job[]=1', 200],
            'password reset' => ['/reset-password/token?email[]=1', 200],
            'sitemap page' => ['/sitemaps/jobs-999999999999999999999.xml', 404],
            'unknown order' => ['/python-jobs?sort=evil', 200],
            'list of orders' => ['/python-jobs?sort[]=newest', 200],
        ];
    }

    #[DataProvider('malformedAddresses')]
    public function test_malformed_addresses_cause_neither_errors_nor_redirects(string $address, int $status): void
    {
        $this->get($address)->assertStatus($status);
    }

    private function signedInUser(): User
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get(route('account.dashboard'))->assertOk();

        return $user;
    }
}
