<?php

namespace App\Models;

use App\Enums\ScrapeRunStatus;
use Database\Factories\ScrapeRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One `jobs:scrape` run: how many jobs each scraper site returned, which sites failed, and what the import did.
 *
 * A run an admin asks for from the scraper health page starts out queued, with `requested_by_id` set and
 * `started_at` holding the time of the request, until `jobs:scrape --queued` picks it up.
 *
 * `sources` maps a scraper site to its result, e.g. ['remoteok' => ['jobs' => 120, 'errors' => []]].
 */
#[Fillable([
    'status', 'requested_by_id', 'started_at', 'finished_at', 'stop_requested_at', 'exit_code', 'jobs_found',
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
            'stop_requested_at' => 'datetime',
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
     * The admin who asked for this run; null for scheduled runs.
     *
     * @return BelongsTo<User, $this>
     */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    /**
     * The run that is queued or still running, if any. A run left "running" past the scraper timeout is ignored:
     * its process was killed before it could record how it ended.
     */
    public static function inProgress(): ?self
    {
        $staleAfter = now()->subSeconds((int) config('jobscraper.timeout_seconds') + 900);

        return static::query()
            ->where(fn ($query) => $query
                ->where('status', ScrapeRunStatus::Queued)
                ->orWhere(fn ($query) => $query->where('status', ScrapeRunStatus::Running)->where('started_at', '>=', $staleAfter)))
            ->latest('started_at')
            ->latest('id')
            ->first();
    }

    /**
     * Take the oldest queued run and mark it running. Only one process can claim a given run.
     */
    public static function claimNextQueued(): ?self
    {
        $run = static::query()->where('status', ScrapeRunStatus::Queued)->oldest('id')->first();

        if ($run === null) {
            return null;
        }

        $claimed = static::query()
            ->whereKey($run->getKey())
            ->where('status', ScrapeRunStatus::Queued)
            ->update(['status' => ScrapeRunStatus::Running, 'started_at' => now()]);

        return $claimed === 1 ? $run->refresh() : null;
    }

    /**
     * Stop this run from the admin panel. A queued run is cancelled at once; a running one is flagged, and
     * `jobs:scrape` stops jobscraper.py the next time it checks (every few seconds).
     */
    public function requestStop(): void
    {
        if ($this->status === ScrapeRunStatus::Queued) {
            $cancelled = static::query()
                ->whereKey($this->getKey())
                ->where('status', ScrapeRunStatus::Queued)
                ->update(['status' => ScrapeRunStatus::Stopped, 'finished_at' => now(), 'stop_requested_at' => now(), 'error' => 'Cancelled before it started.']);

            if ($cancelled === 1) {
                $this->refresh();

                return;
            }

            $this->refresh();
        }

        if ($this->status === ScrapeRunStatus::Running && $this->stop_requested_at === null) {
            $this->forceFill(['stop_requested_at' => now()])->save();
        }
    }

    /**
     * Whether an admin asked for this run to stop. Reads the database, as the request comes from another process.
     */
    public function stopWasRequested(): bool
    {
        return static::query()->whereKey($this->getKey())->whereNotNull('stop_requested_at')->exists();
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
