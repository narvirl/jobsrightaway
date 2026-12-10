<?php

namespace App\Filament\Resources\JobListings;

use App\Enums\ReviewStatus;
use App\Filament\Resources\JobListings\Pages\ListJobListings;
use App\Filament\Resources\JobListings\Tables\JobListingsTable;
use App\Models\JobListing;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Review queue for jobs that employers post on the site (scraped jobs are not listed here).
 */
class JobListingResource extends Resource
{
    protected static ?string $model = JobListing::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $navigationLabel = 'Employer job posts';

    protected static ?string $modelLabel = 'job post';

    protected static ?string $slug = 'job-posts';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('source', JobListing::DIRECT_SOURCE)->with('user');
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = static::getEloquentQuery()->where('review_status', ReviewStatus::Pending)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function table(Table $table): Table
    {
        return JobListingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobListings::route('/'),
        ];
    }
}
