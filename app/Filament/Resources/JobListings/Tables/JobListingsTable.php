<?php

namespace App\Filament\Resources\JobListings\Tables;

use App\Enums\ReviewStatus;
use App\Models\JobListing;
use App\Services\JobFacets;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class JobListingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (JobListing $record): string => $record->company.' · '.$record->location),
                TextColumn::make('category')
                    ->formatStateUsing(fn ($state): string => $state->label()),
                TextColumn::make('user.email')
                    ->label('Posted by')
                    ->searchable(),
                TextColumn::make('apply_url')
                    ->label('Applies at')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn (string $state): string => Str::limit(Str::after($state, 'mailto:'), 40)),
                TextColumn::make('review_status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (ReviewStatus $state): string => $state->label())
                    ->color(fn (ReviewStatus $state): string => match ($state) {
                        ReviewStatus::Pending => 'warning',
                        ReviewStatus::Approved => 'success',
                        ReviewStatus::Rejected => 'danger',
                        ReviewStatus::Closed => 'gray',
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
                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('review_status')
                    ->label('Status')
                    ->options(collect(ReviewStatus::cases())->mapWithKeys(fn (ReviewStatus $status) => [$status->value => $status->label()])->all())
                    ->default(ReviewStatus::Pending->value),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label('Read post')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (JobListing $record): string => $record->title.' · '.$record->company)
                    ->modalContent(fn (JobListing $record) => view('filament.job-post-preview', ['job' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (JobListing $record): bool => in_array($record->review_status, [ReviewStatus::Pending, ReviewStatus::Rejected], true))
                    ->action(function (JobListing $record): void {
                        $record->update([
                            'review_status' => ReviewStatus::Approved,
                            'review_note' => null,
                            'is_active' => true,
                            'posted_at' => now()->toDateString(),
                            'last_seen_at' => now(),
                        ]);
                        app(JobFacets::class)->flush();
                    }),
                Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (JobListing $record): bool => in_array($record->review_status, [ReviewStatus::Pending, ReviewStatus::Approved], true))
                    ->schema([
                        Textarea::make('note')
                            ->label('Reason shown to the employer')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (JobListing $record, array $data): void {
                        $record->update([
                            'review_status' => ReviewStatus::Rejected,
                            'review_note' => $data['note'],
                            'is_active' => false,
                        ]);
                        app(JobFacets::class)->flush();
                    }),
            ]);
    }
}
