<?php

namespace App\Console\Commands;

use App\Services\JobFacets;
use App\Services\JobImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('jobs:expire')]
#[Description('Take jobs off the site that were posted longer ago than the age limit or have left their source')]
class ExpireJobs extends Command
{
    public function handle(JobImporter $importer, JobFacets $facets): int
    {
        $expired = $importer->expireStale();

        if ($expired > 0) {
            $facets->flush();
        }

        $this->info("Expired {$expired} jobs (older than ".config('jobscraper.max_age_days').' days or no longer listed).');

        return self::SUCCESS;
    }
}
