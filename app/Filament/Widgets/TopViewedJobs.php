<?php

namespace App\Filament\Widgets;

use App\Models\JobListing;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * The most viewed jobs with their apply clicks, shown on the admin dashboard.
 */
class TopViewedJobs extends TableWidget
{
    protected static ?int $sort = -1;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Most viewed jobs')
            ->query(JobListing::query()->where('views', '>', 0))
            ->defaultSort('views', 'desc')
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('No job views yet')
            ->columns([
                TextColumn::make('title')
                    ->weight('bold')
                    ->limit(70)
                    ->description(fn (JobListing $record): string => $record->company.($record->location ? ' · '.$record->location : ''))
                    ->url(fn (JobListing $record): string => route('jobs.show', $record), shouldOpenInNewTab: true),
                TextColumn::make('source')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('views')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('apply_clicks')
                    ->label('Apply clicks')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('click_rate')
                    ->label('Click rate')
                    ->state(fn (JobListing $record): string => round($record->apply_clicks / max($record->views, 1) * 100, 1).'%'),
            ]);
    }
}
