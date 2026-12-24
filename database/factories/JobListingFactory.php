<?php

namespace Database\Factories;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\JobType;
use App\Enums\ReviewStatus;
use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JobListing>
 */
class JobListingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement(['Backend Engineer', 'Frontend Developer', 'Data Scientist', 'DevOps Engineer', 'QA Engineer']);
        $company = fake()->company();
        $externalId = sha1(fake()->unique()->url());

        return [
            'external_id' => $externalId,
            'source' => 'remoteok',
            'title' => $title,
            'slug' => Str::slug($title.' at '.$company).'-'.substr($externalId, 0, 6),
            'company' => $company,
            'location' => fake()->city().', '.fake()->country(),
            'work_mode' => fake()->randomElement(WorkMode::cases()),
            'job_type' => JobType::FullTime,
            'experience_level' => ExperienceLevel::Mid,
            'category' => JobCategory::Engineering,
            'salary' => null,
            'description' => fake()->paragraphs(12, true),
            'apply_url' => fake()->url(),
            'posted_at' => now()->subDays(fake()->numberBetween(0, 20))->toDateString(),
            'last_seen_at' => now(),
            'is_active' => true,
        ];
    }

    /**
     * A job whose source only shared a short teaser.
     */
    public function teaserOnly(): static
    {
        return $this->state(fn () => ['description' => fake()->text(200)]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /**
     * A job an employer posted on the site, waiting for review.
     */
    public function directPost(?User $user = null): static
    {
        return $this->state(fn () => [
            'source' => JobListing::DIRECT_SOURCE,
            'user_id' => $user?->id ?? User::factory(),
            'review_status' => ReviewStatus::Pending,
            'is_active' => false,
        ]);
    }
}
