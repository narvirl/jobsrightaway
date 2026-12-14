<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AccountStats;
use App\Filament\Widgets\GoogleAnalyticsStats;
use App\Filament\Widgets\JobPageEngagement;
use App\Filament\Widgets\SignupsChart;
use App\Filament\Widgets\TopCountries;
use App\Filament\Widgets\TopTrafficSources;
use App\Filament\Widgets\TrafficChart;
use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;

/**
 * Sign-ups from the site's own accounts, plus traffic, sources, countries and time on job pages from Google Analytics 4.
 */
class Analytics extends Dashboard
{
    protected static string $routePath = 'analytics';

    protected static ?string $title = 'Analytics';

    protected static ?string $navigationLabel = 'Analytics';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 1;

    public function getWidgets(): array
    {
        return [
            AccountStats::class,
            SignupsChart::class,
            GoogleAnalyticsStats::class,
            TrafficChart::class,
            TopTrafficSources::class,
            TopCountries::class,
            JobPageEngagement::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
