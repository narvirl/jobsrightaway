<?php

namespace App\Filament\Widgets;

use App\Enums\ScrapeRunStatus;
use App\Models\ScrapeRun;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * The last scrape runs, shown on the scraper health page.
 */
class RecentScrapeRuns extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent runs')
            ->query(ScrapeRun::query()->with('requestedBy')->latest('started_at')->latest('id'))
            ->poll(fn (): ?string => ScrapeRun::inProgress() !== null ? '15s' : null)
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('started_at')
                    ->label('Started')
                    ->dateTime(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ScrapeRunStatus $state): string => $state->label())
                    ->color(fn (ScrapeRunStatus $state): string => $state->color()),
                TextColumn::make('requested_by')
                    ->label('Started by')
                    ->state(fn (ScrapeRun $record): string => $record->requested_by_id ? ($record->requestedBy?->name ?? 'Admin') : 'Schedule'),
                TextColumn::make('duration')
                    ->state(fn (ScrapeRun $record): ?string => $record->finished_at?->diffForHumans($record->started_at, syntax: true, short: true))
                    ->placeholder('—'),
                TextColumn::make('jobs_found')
                    ->label('Jobs found')
                    ->numeric(),
                TextColumn::make('created')
                    ->label('New')
                    ->numeric(),
                TextColumn::make('expired')
                    ->numeric(),
                TextColumn::make('failing_sites')
                    ->label('Sites with problems')
                    ->state(fn (ScrapeRun $record): int => count($record->failingSites())),
                TextColumn::make('error')
                    ->limit(80)
                    ->tooltip(fn (ScrapeRun $record): ?string => $record->error)
                    ->placeholder('—'),
            ]);
    }
}
