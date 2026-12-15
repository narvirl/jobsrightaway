<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AccountStats;
use App\Filament\Widgets\GoogleAnalyticsStats;
use App\Filament\Widgets\JobPageEngagement;
use App\Filament\Widgets\SignupsChart;
use App\Filament\Widgets\TopCountries;
use App\Filament\Widgets\TopTrafficSources;
use App\Filament\Widgets\TrafficChart;
use App\Services\GoogleAnalytics;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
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

    /**
     * Which Google account or service account the reports are read with.
     */
    public function getSubheading(): ?string
    {
        $analytics = app(GoogleAnalytics::class);

        return match ($analytics->credentialSource()) {
            'oauth' => 'Google Analytics reports are read with '.($analytics->connection()?->google_email ?? 'the connected Google account').'.',
            'service_account' => 'Google Analytics reports are read with the service account key.',
            default => null,
        };
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        $analytics = app(GoogleAnalytics::class);
        $isConnected = $analytics->connection() !== null;

        return [
            Action::make('connectGoogleAnalytics')
                ->label($isConnected ? 'Reconnect Google Analytics' : 'Connect Google Analytics')
                ->icon(Heroicon::OutlinedLink)
                ->color($isConnected ? 'gray' : 'primary')
                ->url(route('filament.admin.google-analytics.connect'))
                ->visible($analytics->hasOAuthClient()),
            Action::make('disconnectGoogleAnalytics')
                ->label('Disconnect')
                ->color('danger')
                ->outlined()
                ->requiresConfirmation()
                ->modalHeading('Disconnect Google Analytics?')
                ->modalDescription('Reports stop until a Google account is connected again, unless a service account key is set.')
                ->action(function (GoogleAnalytics $analytics): void {
                    $analytics->disconnect();
                    Notification::make()->title('Google Analytics disconnected.')->success()->send();
                    $this->redirect(self::getUrl());
                })
                ->visible($isConnected),
        ];
    }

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
