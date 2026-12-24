<?php

namespace App\Services;

use App\Models\JobListing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Finds live jobs that are listed more than once and marks all but one as copies, so lists show each job once.
 *
 * Two listings are the same job when title, company, location and skills all match. Jobs whose company is
 * hidden ("Confidential") must also start with the same description, since they can belong to different employers.
 */
class JobCopies
{
    private const COMPARED_DESCRIPTION_LENGTH = JobListing::MIN_FULL_DESCRIPTION_LENGTH;

    /**
     * Update the copy flag of every live job; returns how many jobs changed.
     */
    public function mark(): int
    {
        /** @var array<string, array{id: int, rank: int}> $kept */
        $kept = [];
        $copies = [];
        $flagged = [];

        JobListing::query()->live()->toBase()
            ->select(['id', 'title', 'company', 'location', 'skill_names', 'source', 'is_copy'])
            ->selectRaw('substr(description, 1, ?) as description_start', [self::COMPARED_DESCRIPTION_LENGTH])
            ->chunkById(2000, function (Collection $jobs) use (&$kept, &$copies, &$flagged): void {
                foreach ($jobs as $job) {
                    if ($job->is_copy) {
                        $flagged[] = $job->id;
                    }

                    $key = $this->key($job);
                    $rank = $this->rank($job);

                    if (! isset($kept[$key])) {
                        $kept[$key] = ['id' => $job->id, 'rank' => $rank];
                    } elseif ($rank > $kept[$key]['rank']) {
                        $copies[] = $kept[$key]['id'];
                        $kept[$key] = ['id' => $job->id, 'rank' => $rank];
                    } else {
                        $copies[] = $job->id;
                    }
                }
            });

        return $this->flag(array_diff($copies, $flagged), true) + $this->flag(array_diff($flagged, $copies), false);
    }

    private function key(object $job): string
    {
        $parts = [$job->title, $job->company, $job->location, $job->skill_names];

        if ($job->company === 'Confidential') {
            $parts[] = $job->description_start;
        }

        return sha1(Str::lower(implode("\0", array_map(fn (?string $part) => trim((string) $part), $parts))));
    }

    /**
     * Which listing of a job to keep: an employer's own post, then one with a full description, then the oldest.
     */
    private function rank(object $job): int
    {
        return ($job->source === JobListing::DIRECT_SOURCE ? 2 : 0)
            + (mb_strlen((string) $job->description_start) >= self::COMPARED_DESCRIPTION_LENGTH ? 1 : 0);
    }

    /**
     * @param  array<int, int>  $ids
     */
    private function flag(array $ids, bool $isCopy): int
    {
        foreach (array_chunk($ids, 1000) as $chunk) {
            // Not a change to the job itself, so updated_at (the sitemap's "last modified") stays.
            DB::table('job_listings')->whereIn('id', $chunk)->update(['is_copy' => $isCopy]);
        }

        return count($ids);
    }
}
