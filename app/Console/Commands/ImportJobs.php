<?php

namespace App\Console\Commands;

use App\Services\JobFacets;
use App\Services\JobImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('jobs:import {file? : JSON file written by jobscraper.py (defaults to the newest scrape)}')]
#[Description('Import scraped jobs into the website')]
class ImportJobs extends Command
{
    public function handle(JobImporter $importer, JobFacets $facets): int
    {
        $file = $this->argument('file') ?? collect(File::glob(config('jobscraper.output_dir').'/*.json'))
            ->sortByDesc(fn (string $path) => filemtime($path))
            ->first();

        if (! $file) {
            $this->error('No scrape file found. Run `php artisan jobs:scrape` first.');

            return self::FAILURE;
        }

        $this->info("Importing {$file}");
        $stats = $importer->importFile($file);
        $facets->flush();

        $this->table(['Created', 'Updated', 'Skipped', 'Expired'], [array_values($stats)]);

        return self::SUCCESS;
    }
}
