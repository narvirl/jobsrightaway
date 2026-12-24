<?php

namespace App\Console\Commands;

use App\Services\JobCopies;
use App\Services\JobImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('jobs:expire')]
#[Description('Take jobs off the site that were posted longer ago than the age limit or have left their source')]
class ExpireJobs extends Command
{
    public function handle(JobImporter $importer, JobCopies $copies): int
    {
        $expired = $importer->expireStale();

        // The counts on the site catch up by themselves within minutes. Clearing them here every hour
        // made all visitors of that moment recount them at once and use up the database connections.
        $copies->mark();

        $this->info("Expired {$expired} jobs (older than ".config('jobscraper.max_age_days').' days or no longer listed).');

        return self::SUCCESS;
    }
}
