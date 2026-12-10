<?php

namespace App\Services;

use App\Enums\JobType;
use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Models\JobProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Picks the new listings worth emailing to a profile.
 */
class AlertMatcher
{
    /**
     * Jobs added since $since that share a skill or a title word with the profile, best matches first.
     *
     * @return Collection<int, JobListing>
     */
    public function matchesFor(JobProfile $profile, Carbon $since, int $limit = 10): Collection
    {
        $skills = collect($profile->skills ?? [])->filter()->values();
        $titleWords = $this->titleWords((string) $profile->current_title);

        if ($skills->isEmpty() && $titleWords === []) {
            return new Collection;
        }

        return JobListing::active()
            ->with('skills')
            ->where('created_at', '>', $since)
            ->when($profile->job_listing_id, fn (Builder $query) => $query->whereKeyNot($profile->job_listing_id))
            ->when($profile->work_mode_preference === WorkMode::Remote->value, fn (Builder $query) => $query->where('work_mode', WorkMode::Remote))
            ->when($profile->work_mode_preference === WorkMode::Hybrid->value, fn (Builder $query) => $query->whereIn('work_mode', [WorkMode::Remote, WorkMode::Hybrid]))
            ->when($profile->desired_job_type === JobType::Internship->value, fn (Builder $query) => $query->where('job_type', JobType::Internship))
            ->when($profile->desired_job_type !== JobType::Internship->value, fn (Builder $query) => $query->where('job_type', '!=', JobType::Internship))
            ->where(function (Builder $query) use ($skills, $titleWords) {
                if ($skills->isNotEmpty()) {
                    $query->whereHas('skills', fn (Builder $skill) => $skill->whereIn('name', $skills));
                }
                foreach ($titleWords as $word) {
                    $query->orWhere('title', 'like', "%{$word}%");
                }
            })
            ->withCount(['skills as matched_skills' => fn (Builder $skill) => $skill->whereIn('name', $skills->all())])
            ->orderByDesc('matched_skills')
            ->latest('posted_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Meaningful words from the profile's job title ("Senior React Developer" => ["react"]).
     *
     * @return list<string>
     */
    private function titleWords(string $title): array
    {
        $generic = ['senior', 'junior', 'lead', 'staff', 'principal', 'developer', 'engineer', 'software', 'the', 'and', 'of', 'for', 'sr', 'jr', 'ii', 'iii', 'intern', 'manager', 'specialist'];

        return collect(preg_split('/[^a-z0-9+#.]+/', Str::lower($title)))
            ->filter(fn (string $word) => mb_strlen($word) >= 3 && ! in_array($word, $generic, true))
            ->unique()
            ->take(3)
            ->values()
            ->all();
    }
}
