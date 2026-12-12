<?php

namespace App\Filament\Resources\ScrapedJobs\Pages;

use App\Filament\Resources\ScrapedJobs\ScrapedJobResource;
use Filament\Resources\Pages\ListRecords;

class ListScrapedJobs extends ListRecords
{
    protected static string $resource = ScrapedJobResource::class;
}
