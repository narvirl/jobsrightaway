<?php

namespace Database\Factories;

use App\Enums\ScrapeRunStatus;
use App\Models\ScrapeRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScrapeRun>
 */
class ScrapeRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = now()->subHours(fake()->numberBetween(1, 48));

        return [
            'status' => ScrapeRunStatus::Succeeded,
            'started_at' => $startedAt,
            'finished_at' => $startedAt->copy()->addMinutes(fake()->numberBetween(5, 40)),
            'exit_code' => 0,
            'jobs_found' => 150,
            'created' => 40,
            'updated' => 100,
            'skipped' => 10,
            'expired' => 5,
            'sources' => [
                'remoteok' => ['jobs' => 100, 'errors' => []],
                'himalayas' => ['jobs' => 50, 'errors' => []],
            ],
            'error' => null,
        ];
    }

    public function failed(string $error = 'Scraper produced no output (exit code 1).'): static
    {
        return $this->state(fn () => [
            'status' => ScrapeRunStatus::Failed,
            'exit_code' => 1,
            'jobs_found' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'expired' => 0,
            'error' => $error,
        ]);
    }
}
