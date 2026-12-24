<?php

namespace Database\Factories;

use App\Models\JobProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JobProfile>
 */
class JobProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'full_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'city' => fake()->city(),
            'current_title' => 'Developer',
            'experience_years' => 3,
            'desired_job_type' => 'full-time',
            'work_mode_preference' => 'remote',
            'skills' => ['PHP', 'Laravel'],
            'alert_frequency' => 'weekly',
            'alerts_consent' => true,
            'email_confirmed_at' => now(),
        ];
    }

    /**
     * Asked for alerts, but has not opened the confirmation link yet.
     */
    public function unconfirmed(): static
    {
        return $this->state(fn () => ['email_confirmed_at' => null]);
    }
}
