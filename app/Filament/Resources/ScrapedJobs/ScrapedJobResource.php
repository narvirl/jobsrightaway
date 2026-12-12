<?php

namespace App\Filament\Resources\ScrapedJobs;

use App\Filament\Resources\ScrapedJobs\Pages\EditScrapedJob;
use App\Filament\Resources\ScrapedJobs\Pages\ListScrapedJobs;
use App\Filament\Resources\ScrapedJobs\Schemas\ScrapedJobForm;
use App\Filament\Resources\ScrapedJobs\Tables\ScrapedJobsTable;
use App\Models\JobListing;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Hide or correct jobs the scraper imported (employer posts live in the job post review queue).
 *
 * The panel only lets admins in, and JobListingPolicy is about employers editing their own posts,
 * so the policy is not consulted here.
 */
class ScrapedJobResource extends Resource
{
    protected static ?string $model = JobListing::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?string $navigationLabel = 'Scraped jobs';

    protected static ?string $modelLabel = 'scraped job';

    protected static ?string $slug = 'scraped-jobs';

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $shouldSkipAuthorization = true;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('source', '!=', JobListing::DIRECT_SOURCE);
    }

    public static function form(Schema $schema): Schema
    {
        return ScrapedJobForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScrapedJobsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScrapedJobs::route('/'),
            'edit' => EditScrapedJob::route('/{record}/edit'),
        ];
    }
}
