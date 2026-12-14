<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable(['name', 'email'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (User $record): string => self::statusOf($record))
                    ->color(fn (string $state): string => match ($state) {
                        'Admin' => 'warning',
                        'Disabled' => 'danger',
                        default => 'success',
                    }),
                TextColumn::make('profile.alert_frequency')
                    ->label('Job alerts')
                    ->state(fn (User $record): ?string => $record->profile?->alerts_consent ? ucfirst((string) $record->profile->alert_frequency) : null)
                    ->placeholder('Off')
                    ->toggleable(),
                TextColumn::make('saved_jobs_count')
                    ->label('Saved jobs')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('job_clicks_count')
                    ->label('Apply clicks')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('job_posts_count')
                    ->label('Job posts')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Signed up')
                    ->since()
                    ->dateTimeTooltip()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('signed_up')
                    ->label('Signed up')
                    ->options(['1' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days', '90' => 'Last 90 days'])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('created_at', '>=', today()->subDays((int) $data['value'] - 1))
                        : $query),
                TernaryFilter::make('admin')
                    ->label('Admins')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->role(User::ADMIN_ROLE),
                        false: fn (Builder $query): Builder => $query->withoutRole(User::ADMIN_ROLE),
                    ),
                TernaryFilter::make('disabled_at')
                    ->label('Disabled')
                    ->nullable(),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make(self::accountActions()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('disable')
                        ->label('Disable selected')
                        ->icon('heroicon-o-no-symbol')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('They are signed out and can no longer sign in. Your own account is skipped.')
                        ->action(fn (Collection $records) => $records
                            ->reject(fn (User $record): bool => self::isCurrentUser($record) || $record->isDisabled())
                            ->each->disable())
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('delete')
                        ->label('Delete selected')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('Their accounts, profiles and saved jobs are deleted for good. Jobs they posted stay. Your own account is skipped.')
                        ->action(fn (Collection $records) => $records
                            ->reject(fn (User $record): bool => self::isCurrentUser($record))
                            ->each->delete())
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    /**
     * Disable or enable, grant or remove the admin role, and delete; none of them can be used on your own account.
     *
     * @return list<Action>
     */
    public static function accountActions(): array
    {
        return [
            Action::make('disable')
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('They are signed out and can no longer sign in. Their data stays, and you can enable the account again.')
                ->visible(fn (User $record): bool => ! $record->isDisabled() && ! self::isCurrentUser($record))
                ->action(function (User $record): void {
                    $record->disable();
                    Notification::make()->title($record->email.' is disabled')->success()->send();
                }),
            Action::make('enable')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (User $record): bool => $record->isDisabled())
                ->action(function (User $record): void {
                    $record->enable();
                    Notification::make()->title($record->email.' can sign in again')->success()->send();
                }),
            Action::make('makeAdmin')
                ->label('Make admin')
                ->icon('heroicon-o-shield-check')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Admins can open this panel: review job posts, hide jobs and manage every account.')
                ->visible(fn (User $record): bool => ! $record->isAdmin())
                ->action(function (User $record): void {
                    $record->assignRole(Role::findOrCreate(User::ADMIN_ROLE, 'web'));
                    Notification::make()->title($record->email.' is now an admin')->success()->send();
                }),
            Action::make('removeAdmin')
                ->label('Remove admin')
                ->icon('heroicon-o-shield-exclamation')
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (User $record): bool => $record->isAdmin() && ! self::isCurrentUser($record))
                ->action(function (User $record): void {
                    $record->removeRole(User::ADMIN_ROLE);
                    Notification::make()->title($record->email.' is no longer an admin')->success()->send();
                }),
            DeleteAction::make()
                ->modalDescription('The account, profile and saved jobs are deleted for good. Jobs they posted stay on the site.')
                ->visible(fn (User $record): bool => ! self::isCurrentUser($record)),
        ];
    }

    private static function isCurrentUser(User $record): bool
    {
        return $record->is(auth()->user());
    }

    private static function statusOf(User $record): string
    {
        return match (true) {
            $record->isDisabled() => 'Disabled',
            $record->isAdmin() => 'Admin',
            default => 'Active',
        };
    }
}
