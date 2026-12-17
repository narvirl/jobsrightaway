<?php

namespace App\Filament\Resources\ScrapedJobs\Tables;

use App\Models\JobListing;
use App\Services\JobFacets;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ScrapedJobsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('last_seen_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable(['title', 'company'])
                    ->weight('bold')
                    ->limit(70)
                    ->description(fn (JobListing $record): string => $record->company.($record->location ? ' · '.$record->location : '')),
                TextColumn::make('source')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('category')
                    ->formatStateUsing(fn ($state): string => $state->label())
                    ->toggleable(),
                TextColumn::make('visibility')
                    ->label('Status')
                    ->badge()
                    ->state(fn (JobListing $record): string => self::visibilityOf($record))
                    ->color(fn (string $state): string => match ($state) {
                        'Live' => 'success',
                        'Hidden' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('views')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('apply_clicks')
                    ->label('Apply clicks')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('edited_at')
                    ->label('Edited')
                    ->since()
                    ->placeholder('—')
                    ->tooltip('The scraper keeps an edited job as you left it')
                    ->toggleable(),
                TextColumn::make('posted_at')
                    ->label('Posted')
                    ->date()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('last_seen_at')
                    ->label('Last scraped')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(['live' => 'Live', 'hidden' => 'Hidden', 'expired' => 'Expired'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'live' => $query->active()->whereNull('hidden_at'),
                        'hidden' => $query->whereNotNull('hidden_at'),
                        'expired' => $query->whereNull('hidden_at')->where(fn (Builder $expired) => $expired->where('is_active', false)
                            ->orWhere(fn (Builder $old) => $old->postedBefore(JobListing::oldestLiveDate()))),
                        default => $query,
                    }),
                SelectFilter::make('source')
                    ->options(fn (): array => JobListing::query()
                        ->where('source', '!=', JobListing::DIRECT_SOURCE)
                        ->distinct()
                        ->orderBy('source')
                        ->pluck('source', 'source')
                        ->all())
                    ->searchable(),
                TernaryFilter::make('edited')
                    ->label('Edited by an admin')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('edited_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('edited_at'),
                    ),
            ])
            ->recordActions([
                EditAction::make(),
                self::hideAction(),
                self::unhideAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('hide')
                        ->label('Hide selected')
                        ->icon('heroicon-o-eye-slash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->reject(fn (JobListing $record): bool => $record->isHidden())->each->hide();
                            app(JobFacets::class)->flush();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unhide')
                        ->label('Show selected again')
                        ->icon('heroicon-o-eye')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->filter(fn (JobListing $record): bool => $record->isHidden())->each->unhide();
                            app(JobFacets::class)->flush();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function hideAction(): Action
    {
        return Action::make('hide')
            ->icon('heroicon-o-eye-slash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('The job comes off the site and stays hidden even when the scraper finds it again.')
            ->visible(fn (JobListing $record): bool => ! $record->isHidden())
            ->action(function (JobListing $record): void {
                $record->hide();
                app(JobFacets::class)->flush();
            });
    }

    public static function unhideAction(): Action
    {
        return Action::make('unhide')
            ->label('Show again')
            ->icon('heroicon-o-eye')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (JobListing $record): bool => $record->isHidden())
            ->action(function (JobListing $record): void {
                $record->unhide();
                app(JobFacets::class)->flush();
            });
    }

    private static function visibilityOf(JobListing $record): string
    {
        return match (true) {
            $record->isHidden() => 'Hidden',
            $record->isLive() => 'Live',
            default => 'Expired',
        };
    }
}
