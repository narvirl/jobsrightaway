<?php

namespace App\Services;

use App\Enums\ScrapeRunStatus;
use App\Models\ScrapeRun;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Starts a scrape on demand from the admin panel.
 *
 * The request is stored as a queued scrape run, then `jobs:scrape --queued` is started as a detached
 * background process so the web request returns at once. If the server refuses to start processes,
 * the scheduler's `jobs:scrape --queued` entry picks the run up at the next cron run instead.
 */
class ScraperLauncher
{
    /**
     * Queue a scrape for the given admin and try to start it now.
     *
     * @return array{run: ScrapeRun, started: bool}
     */
    public function request(User $admin): array
    {
        $run = ScrapeRun::create([
            'status' => ScrapeRunStatus::Queued,
            'requested_by_id' => $admin->getKey(),
            'started_at' => now(),
        ]);

        return ['run' => $run, 'started' => $this->startInBackground()];
    }

    /**
     * Start `jobs:scrape --queued` detached from the web request, writing to the scraper log.
     */
    public function startInBackground(): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return false;
        }

        $command = sprintf(
            'nohup %s artisan jobs:scrape --queued < /dev/null >> %s 2>&1 &',
            escapeshellarg((string) config('jobscraper.php')),
            escapeshellarg(storage_path('logs/scraper.log')),
        );

        try {
            return Process::path(base_path())->timeout(30)->run($command)->successful();
        } catch (Throwable $e) {
            Log::warning('Could not start the scraper in the background', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
