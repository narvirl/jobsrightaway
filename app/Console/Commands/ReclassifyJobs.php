<?php

namespace App\Console\Commands;

use App\Models\JobListing;
use App\Services\JobClassifier;
use App\Services\JobFacets;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

#[Signature('jobs:reclassify')]
#[Description('Recompute category, experience level, India flag and ranking for stored jobs')]
class ReclassifyJobs extends Command
{
    public function handle(JobClassifier $classifier, JobFacets $facets): int
    {
        $changed = 0;

        JobListing::query()->chunkById(500, function (Collection $jobs) use ($classifier, &$changed) {
            foreach ($jobs as $job) {
                $category = $classifier->category($job->title);
                $level = $classifier->experienceLevel($job->title, (string) $job->experience);
                $isIndia = $classifier->isIndia((string) $job->location);

                $job->fill([
                    'category' => $category,
                    'experience_level' => $level,
                    'is_india' => $isIndia,
                    'rank_score' => $classifier->rankScore($job->work_mode, $isIndia, $category, $level),
                ]);

                if ($job->isDirty()) {
                    $job->saveQuietly();
                    $changed++;
                }
            }
        });

        $facets->flush();
        $this->info("Updated {$changed} jobs.");

        return self::SUCCESS;
    }
}
