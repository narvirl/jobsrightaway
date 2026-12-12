<?php

namespace App\Filament\Resources\ScrapedJobs\Schemas;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\JobType;
use App\Enums\WorkMode;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class ScrapedJobForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Job')
                    ->description('Saving marks the job as edited, so the daily scrape keeps your changes.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->required()->maxLength(250)->columnSpanFull(),
                        TextInput::make('company')->required()->maxLength(200),
                        TextInput::make('location')->maxLength(250),
                        Select::make('work_mode')->options(self::enumOptions(WorkMode::cases()))->required(),
                        Select::make('job_type')->options(self::enumOptions(JobType::cases()))->required(),
                        Select::make('experience_level')->options(self::enumOptions(ExperienceLevel::cases()))->required(),
                        Select::make('category')->options(self::enumOptions(JobCategory::cases()))->required(),
                        TextInput::make('salary')->maxLength(120),
                        TextInput::make('experience')->maxLength(250),
                        Toggle::make('is_india')->label('Based in India')->columnSpanFull(),
                        TextInput::make('apply_url')->label('Apply URL')->url()->required()->columnSpanFull(),
                        Textarea::make('description')->rows(14)->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * @param  list<UnitEnum>  $cases
     * @return array<string, string>
     */
    private static function enumOptions(array $cases): array
    {
        return collect($cases)->mapWithKeys(fn ($case): array => [$case->value => $case->label()])->all();
    }
}
