<?php

namespace App\Filament\Widgets;

use App\Models\JobListing;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Str;

/**
 * The most viewed jobs with their apply clicks, shown on the admin dashboard.
 */
class TopViewedJobs extends TableWidget
{
    protected static ?int $sort = -1;

    /** Longest title or subtitle shown before it is cut with an ellipsis; the full text shows on hover. */
    private const TEXT_LIMIT = 60;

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
                    ->limit(self::TEXT_LIMIT)
                    ->description(fn (JobListing $record): string => Str::limit(self::subtitleOf($record), self::TEXT_LIMIT))
                    ->tooltip(fn (JobListing $record): ?string => Str::length($record->title) > self::TEXT_LIMIT || Str::length(self::subtitleOf($record)) > self::TEXT_LIMIT
                        ? $record->title.' · '.self::subtitleOf($record)
                        : null)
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

    /**
     * The company and location line under a job's title.
     */
    private static function subtitleOf(JobListing $record): string
    {
        return $record->company.($record->location ? ' · '.$record->location : '');
    }
}
