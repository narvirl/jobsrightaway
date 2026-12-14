<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ReadsGoogleAnalytics;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Str;

/**
 * The most viewed job pages over the last 28 days and how long each view kept the page in front of the
 * visitor (GA4 engagement time: the tab was visible and focused), read from Google Analytics 4.
 */
class JobPageEngagement extends TableWidget
{
    use ReadsGoogleAnalytics;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Time spent on job pages, last 28 days')
            ->description('Average time a job page was open and in front of the visitor, per view')
            ->records(fn (): array => $this->fromGoogleAnalytics(fn ($analytics): array => $analytics->jobPages(self::REPORT_DAYS), []))
            ->paginated(false)
            ->emptyStateHeading('No job page data')
            ->emptyStateDescription(fn (): ?string => $this->analyticsProblem)
            ->columns([
                TextColumn::make('title')
                    ->label('Job')
                    ->weight('bold')
                    ->state(fn (array $record): string => self::jobTitle($record['title']))
                    ->limit(70)
                    ->url(fn (array $record): string => url($record['path']), shouldOpenInNewTab: true),
                TextColumn::make('views')
                    ->numeric(),
                TextColumn::make('users')
                    ->label('Visitors')
                    ->numeric(),
                TextColumn::make('seconds_per_view')
                    ->label('Avg time per view')
                    ->formatStateUsing(fn (float $state): string => GoogleAnalyticsStats::duration($state)),
            ]);
    }

    /**
     * The page title without the " · JobsRightAway" suffix the layout adds.
     */
    private static function jobTitle(string $pageTitle): string
    {
        return Str::beforeLast($pageTitle, ' · ') ?: $pageTitle;
    }
}
