<?php

namespace App\Console\Commands;

use App\Services\JobFacets;
use App\Services\LandingPages;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('jobs:warm-counts')]
#[Description('Refresh the saved job counts, so no visitor has to wait for them')]
class WarmCounts extends Command
{
    public function handle(JobFacets $facets, LandingPages $landings): int
    {
        $facets->warm();
        $landings->counts();

        $this->info('Job counts are up to date.');

        return self::SUCCESS;
    }
}
