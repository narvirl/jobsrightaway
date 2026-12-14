<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ReadsGoogleAnalytics;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Visitors by country over the last 28 days, read from Google Analytics 4.
 */
class TopCountries extends TableWidget
{
    use ReadsGoogleAnalytics;

    protected static bool $isDiscovered = false;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Top countries, last 28 days')
            ->records(fn (): array => $this->fromGoogleAnalytics(fn ($analytics): array => $analytics->topCountries(self::REPORT_DAYS), []))
            ->paginated(false)
            ->emptyStateHeading('No country data')
            ->emptyStateDescription(fn (): ?string => $this->analyticsProblem)
            ->columns([
                TextColumn::make('country')
                    ->weight('bold'),
                TextColumn::make('users')
                    ->label('Visitors')
                    ->numeric(),
                TextColumn::make('page_views')
                    ->label('Page views')
                    ->numeric(),
            ]);
    }
}
