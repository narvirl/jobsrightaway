<?php

namespace App\Models;

use App\Enums\ScrapeRunStatus;
use Database\Factories\ScrapeRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One `jobs:scrape` run: how many jobs each scraper site returned, which sites failed, and what the import did.
 *
 * `sources` maps a scraper site to its result, e.g. ['remoteok' => ['jobs' => 120, 'errors' => []]].
 */
#[Fillable([
    'status', 'started_at', 'finished_at', 'exit_code', 'jobs_found',
    'created', 'updated', 'skipped', 'expired', 'sources', 'error',
])]
class ScrapeRun extends Model
{
    /** @use HasFactory<ScrapeRunFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => ScrapeRunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'exit_code' => 'integer',
            'jobs_found' => 'integer',
            'created' => 'integer',
            'updated' => 'integer',
            'skipped' => 'integer',
            'expired' => 'integer',
            'sources' => 'array',
        ];
    }

    /**
     * The most recent run, finished or not.
     */
    public static function latestRun(): ?self
    {
        return static::query()->latest('started_at')->latest('id')->first();
    }

    /**
     * The scraper sites of this run, failing and empty sites first, as rows for the health table.
     *
     * @return array<string, array{site: string, jobs: int, errors: list<string>, healthy: bool}>
     */
    public function siteResults(): array
    {
        return collect($this->sources ?? [])
            ->map(fn (array $result, string $site): array => [
                'site' => $site,
                'jobs' => (int) ($result['jobs'] ?? 0),
                'errors' => array_values(array_map('strval', (array) ($result['errors'] ?? []))),
                'healthy' => empty($result['errors']) && (int) ($result['jobs'] ?? 0) > 0,
            ])
            ->sortBy([['healthy', 'asc'], ['jobs', 'desc'], ['site', 'asc']])
            ->all();
    }

    /**
     * Sites that raised an error or returned no jobs.
     *
     * @return list<string>
     */
    public function failingSites(): array
    {
        return collect($this->siteResults())->reject(fn (array $row): bool => $row['healthy'])->keys()->values()->all();
    }
}
