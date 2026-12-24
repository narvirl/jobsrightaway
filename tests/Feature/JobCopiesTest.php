<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobCopiesTest extends TestCase
{
    use RefreshDatabase;

    private const SAME = ['title' => 'Flutter Developer', 'company' => 'Acme', 'location' => 'Pune, India'];

    public function test_a_job_listed_several_times_is_shown_once(): void
    {
        $first = JobListing::factory()->create(self::SAME);
        $copy = JobListing::factory()->create(self::SAME);
        $elsewhere = JobListing::factory()->create([...self::SAME, 'location' => 'Delhi, India']);

        $this->artisan('jobs:expire')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$first->id, $elsewhere->id], JobListing::active()->pluck('id')->all());
        $this->get(route('jobs.show', $copy))->assertOk();
    }

    public function test_the_listing_with_the_full_description_is_kept(): void
    {
        JobListing::factory()->teaserOnly()->create(self::SAME);
        $full = JobListing::factory()->create(self::SAME);

        $this->artisan('jobs:expire');

        $this->assertSame([$full->id], JobListing::active()->pluck('id')->all());
    }

    public function test_an_employers_own_post_is_kept(): void
    {
        JobListing::factory()->create(self::SAME);
        $direct = JobListing::factory()->directPost()->create([...self::SAME, 'is_active' => true]);

        $this->artisan('jobs:expire');

        $this->assertSame([$direct->id], JobListing::active()->pluck('id')->all());
    }

    public function test_a_copy_returns_when_the_kept_listing_closes(): void
    {
        $first = JobListing::factory()->create(self::SAME);
        $copy = JobListing::factory()->create(self::SAME);
        $this->artisan('jobs:expire');
        $first->update(['is_active' => false]);

        $this->artisan('jobs:expire');

        $this->assertFalse($copy->fresh()->is_copy);
    }

    public function test_jobs_of_hidden_companies_need_the_same_description(): void
    {
        $hidden = [...self::SAME, 'company' => 'Confidential'];
        JobListing::factory()->create([...$hidden, 'description' => str_repeat('One employer. ', 60)]);
        JobListing::factory()->create([...$hidden, 'description' => str_repeat('Another employer. ', 60)]);

        $this->artisan('jobs:expire');

        $this->assertSame(2, JobListing::active()->count());
    }

    public function test_a_saved_copy_stays_on_the_account_page(): void
    {
        $user = User::factory()->create();
        JobListing::factory()->create(self::SAME);
        $copy = JobListing::factory()->create(self::SAME);
        $user->savedJobs()->attach($copy);
        $this->artisan('jobs:expire');

        $this->actingAs($user)->get(route('account.dashboard'))->assertOk()->assertSee(route('jobs.show', $copy), false);
    }
}
