<?php

namespace App\Filament\Widgets;

use App\Models\JobListing;
use App\Services\VisitorCounter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The public counters (site visitors, job views, apply clicks), shown on the admin dashboard.
 */
class SiteCounterStats extends StatsOverviewWidget
{
    protected static ?int $sort = -2;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Site counters';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $totals = JobListing::query()
            ->toBase()
            ->selectRaw('COALESCE(SUM(views), 0) as views, COALESCE(SUM(apply_clicks), 0) as apply_clicks')
            ->selectRaw('SUM(CASE WHEN views > 0 THEN 1 ELSE 0 END) as viewed_jobs')
            ->first();

        $views = (int) $totals->views;
        $applyClicks = (int) $totals->apply_clicks;
        $clickRate = $views > 0 ? round($applyClicks / $views * 100, 1) : 0;

        return [
            Stat::make('Site visitors', number_format(app(VisitorCounter::class)->currentVisitors()))
                ->description('Since the counter started, bots excluded')
                ->icon('heroicon-o-users'),
            Stat::make('Job views', number_format($views))
                ->description(number_format((int) $totals->viewed_jobs).' jobs viewed at least once')
                ->icon('heroicon-o-eye'),
            Stat::make('Apply clicks', number_format($applyClicks))
                ->description($clickRate.'% of job views')
                ->icon('heroicon-o-cursor-arrow-rays'),
        ];
    }
}
