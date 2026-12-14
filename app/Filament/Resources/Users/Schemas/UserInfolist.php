<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Account')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('email')->copyable(),
                        TextEntry::make('created_at')
                            ->label('Signed up')
                            ->dateTime()
                            ->helperText(fn (User $record): string => $record->created_at->diffForHumans()),
                        TextEntry::make('status')
                            ->badge()
                            ->state(fn (User $record): string => match (true) {
                                $record->isDisabled() => 'Disabled '.$record->disabled_at->diffForHumans(),
                                $record->isAdmin() => 'Admin',
                                default => 'Active',
                            })
                            ->color(fn (User $record): string => match (true) {
                                $record->isDisabled() => 'danger',
                                $record->isAdmin() => 'warning',
                                default => 'success',
                            }),
                        TextEntry::make('saved_jobs_count')
                            ->label('Saved jobs')
                            ->numeric(),
                        TextEntry::make('job_clicks_count')
                            ->label('Apply clicks')
                            ->numeric(),
                        TextEntry::make('job_posts_count')
                            ->label('Jobs posted')
                            ->numeric(),
                    ]),
                Section::make('Job profile')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('profile.current_title')->label('Current title')->placeholder('—'),
                        TextEntry::make('profile.city')->label('City')->placeholder('—'),
                        TextEntry::make('profile.experience_years')->label('Experience (years)')->placeholder('—'),
                        TextEntry::make('profile.phone')->label('Phone')->placeholder('—'),
                        TextEntry::make('profile.skills')->label('Skills')->badge()->placeholder('—')->columnSpanFull(),
                        TextEntry::make('job_alerts')
                            ->label('Job alerts')
                            ->state(fn (User $record): string => $record->profile?->alerts_consent ? ucfirst((string) $record->profile->alert_frequency) : 'Off'),
                        TextEntry::make('profile.linkedin_url')->label('LinkedIn')->url(fn (?string $state): ?string => $state)->openUrlInNewTab()->placeholder('—'),
                    ]),
            ]);
    }
}
