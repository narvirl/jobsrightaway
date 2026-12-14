<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ReadsGoogleAnalytics;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Visitors, page views and engagement over the last 28 days, read from Google Analytics 4.
 */
class GoogleAnalyticsStats extends StatsOverviewWidget
{
    use ReadsGoogleAnalytics;

    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Google Analytics, last 28 days';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $overview = $this->fromGoogleAnalytics(fn ($analytics): array => $analytics->overview(self::REPORT_DAYS), null);

        if ($overview === null) {
            return [
                Stat::make('Google Analytics', 'Not available')
                    ->description($this->analyticsProblem)
                    ->color('warning')
                    ->icon('heroicon-o-exclamation-triangle'),
            ];
        }

        $engagementRate = $overview['sessions'] > 0 ? round($overview['engaged_sessions'] / $overview['sessions'] * 100) : 0;

        return [
            Stat::make('Visitors', number_format($overview['users']))
                ->description(number_format($overview['new_users']).' new')
                ->icon('heroicon-o-users'),
            Stat::make('Page views', number_format($overview['page_views']))
                ->description(number_format($overview['sessions']).' visits')
                ->icon('heroicon-o-eye'),
            Stat::make('Time on site per visitor', self::duration($overview['users'] > 0 ? $overview['engagement_seconds'] / $overview['users'] : 0))
                ->description('Total '.self::duration($overview['engagement_seconds']))
                ->icon('heroicon-o-clock'),
            Stat::make('Engaged visits', $engagementRate.'%')
                ->description('Stayed 10s+, viewed 2+ pages or converted')
                ->icon('heroicon-o-hand-thumb-up'),
        ];
    }

    /**
     * Seconds as "1h 5m", "3m 20s" or "45s".
     */
    public static function duration(float $seconds): string
    {
        $seconds = (int) round($seconds);

        return match (true) {
            $seconds >= 3600 => intdiv($seconds, 3600).'h '.intdiv($seconds % 3600, 60).'m',
            $seconds >= 60 => intdiv($seconds, 60).'m '.($seconds % 60).'s',
            default => $seconds.'s',
        };
    }
}
