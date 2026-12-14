<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ReadsGoogleAnalytics;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Where visits came from over the last 28 days (source / medium), read from Google Analytics 4.
 */
class TopTrafficSources extends TableWidget
{
    use ReadsGoogleAnalytics;

    protected static bool $isDiscovered = false;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Top traffic sources, last 28 days')
            ->records(fn (): array => $this->fromGoogleAnalytics(fn ($analytics): array => $analytics->topSources(self::REPORT_DAYS), []))
            ->paginated(false)
            ->emptyStateHeading('No traffic data')
            ->emptyStateDescription(fn (): ?string => $this->analyticsProblem)
            ->columns([
                TextColumn::make('source')
                    ->label('Source / medium')
                    ->weight('bold'),
                TextColumn::make('sessions')
                    ->label('Visits')
                    ->numeric(),
                TextColumn::make('users')
                    ->label('Visitors')
                    ->numeric(),
                TextColumn::make('engaged_rate')
                    ->label('Engaged')
                    ->state(fn (array $record): string => ($record['sessions'] > 0 ? round($record['engaged_sessions'] / $record['sessions'] * 100) : 0).'%'),
            ]);
    }
}
