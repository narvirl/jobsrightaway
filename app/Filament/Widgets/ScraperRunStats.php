<?php

namespace App\Filament\Widgets;

use App\Enums\ScrapeRunStatus;
use App\Models\JobListing;
use App\Models\ScrapeRun;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Summary of the last scrape run, shown on the scraper health page.
 */
class ScraperRunStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    protected function getPollingInterval(): ?string
    {
        return ScrapeRun::inProgress() !== null ? '15s' : null;
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $run = ScrapeRun::latestRun();
        $liveScrapedJobs = Stat::make('Live scraped jobs', number_format(JobListing::active()->where('source', '!=', JobListing::DIRECT_SOURCE)->count()))
            ->description(number_format(JobListing::whereNotNull('hidden_at')->count()).' hidden by admins');

        if ($run === null) {
            return [
                Stat::make('Last run', 'Never')->description('No scrape has been recorded yet')->color('warning'),
                $liveScrapedJobs,
            ];
        }

        $isOverdue = $run->started_at->lt(now()->subHours(36));
        $sites = $run->siteResults();
        $failing = $run->failingSites();
        $duration = $run->finished_at ? $run->started_at->diffForHumans($run->finished_at, syntax: true, short: true) : null;

        return [
            Stat::make('Last run', $run->status->label())
                ->description($run->started_at->diffForHumans().($duration ? ', took '.$duration : '').($isOverdue ? '. No run in the last 36 hours' : ''))
                ->color($isOverdue ? 'warning' : $run->status->color()),
            Stat::make('Jobs found', number_format($run->jobs_found))
                ->description($run->status === ScrapeRunStatus::Succeeded
                    ? "{$run->created} new, {$run->updated} updated, {$run->expired} expired"
                    : 'Not imported'),
            Stat::make('Sites with problems', count($failing).' of '.count($sites))
                ->description(count($failing) > 0 ? implode(', ', array_slice($failing, 0, 5)).(count($failing) > 5 ? '…' : '') : 'Every site returned jobs')
                ->color(count($failing) > 0 ? 'danger' : 'success'),
            $liveScrapedJobs,
        ];
    }
}
