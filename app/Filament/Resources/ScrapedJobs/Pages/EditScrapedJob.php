<?php

namespace App\Filament\Resources\ScrapedJobs\Pages;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\WorkMode;
use App\Filament\Resources\ScrapedJobs\ScrapedJobResource;
use App\Filament\Resources\ScrapedJobs\Tables\ScrapedJobsTable;
use App\Models\JobListing;
use App\Services\JobClassifier;
use App\Services\JobFacets;
use App\Services\JobImporter;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

/**
 * @property JobListing $record
 */
class EditScrapedJob extends EditRecord
{
    protected static string $resource = ScrapedJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('View on site')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (JobListing $record): string => route('jobs.show', $record), shouldOpenInNewTab: true)
                ->visible(fn (JobListing $record): bool => $record->is_active),
            ScrapedJobsTable::hideAction(),
            ScrapedJobsTable::unhideAction(),
            Action::make('useScrapedData')
                ->label('Use scraped data again')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Your edits stay until the next scrape, which then overwrites them with what the job board shows.')
                ->visible(fn (JobListing $record): bool => $record->edited_at !== null)
                ->action(fn (JobListing $record) => $record->update(['edited_at' => null])),
        ];
    }

    /**
     * Mark the job as edited so the scraper stops overwriting it, and re-rank it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['edited_at'] = now();
        $data['rank_score'] = app(JobClassifier::class)->rankScore(
            WorkMode::from($data['work_mode']),
            (bool) $data['is_india'],
            JobCategory::from($data['category']),
            ExperienceLevel::from($data['experience_level']),
        );

        return $data;
    }

    protected function afterSave(): void
    {
        app(JobImporter::class)->syncSkills($this->record);
        app(JobFacets::class)->flush();
    }
}
