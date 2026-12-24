<?php

namespace App\Services;

use App\Enums\WorkMode;
use App\Models\JobListing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Cached counts that power the filter sidebar and the home page.
 */
class JobFacets
{
    /** Fresh for 15 minutes; for a day after that the old numbers are served while one request recounts them. */
    private const TTL_SECONDS = [900, 86400];

    /**
     * @return array<string, int>
     */
    public function counts(string $column): array
    {
        return Cache::flexible("facets.{$column}", self::TTL_SECONDS, fn () => JobListing::active()
            ->selectRaw("{$column} as value, count(*) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->pluck('total', 'value')
            ->all());
    }

    /**
     * @return list<object{name: string, slug: string, total: int}>
     */
    public function topSkills(int $limit = 24): array
    {
        // The cache only stores plain arrays (cache.serializable_classes = false), so rebuild objects after.
        $rows = Cache::flexible("facets.skills.{$limit}", self::TTL_SECONDS, fn () => DB::table('skills')
            ->join('job_listing_skill', 'skills.id', '=', 'job_listing_skill.skill_id')
            ->join('job_listings', 'job_listings.id', '=', 'job_listing_skill.job_listing_id')
            ->whereIn('job_listings.id', JobListing::active()->select('id'))
            ->select('skills.name', 'skills.slug', DB::raw('count(*) as total'))
            ->groupBy('skills.id', 'skills.name', 'skills.slug')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn (object $row) => (array) $row)
            ->all());

        return array_map(fn (array $row) => (object) $row, $rows);
    }

    /**
     * Most common concrete locations (remote-ish labels are covered by the work mode filter).
     *
     * @return array<string, int>
     */
    public function topLocations(int $limit = 12): array
    {
        return Cache::flexible("facets.locations.{$limit}", self::TTL_SECONDS, fn () => JobListing::active()
            ->whereNotNull('location')
            ->where('work_mode', '!=', WorkMode::Remote)
            ->where('location', 'not like', '%|%')
            ->whereRaw('length(location) between 3 and 40')
            ->selectRaw('location, count(*) as total')
            ->groupBy('location')
            ->orderByDesc('total')
            ->limit($limit)
            ->pluck('total', 'location')
            ->all());
    }

    /**
     * @return array<string, int>
     */
    public function topCompanies(int $limit = 12): array
    {
        return Cache::flexible("facets.companies.{$limit}", self::TTL_SECONDS, fn () => JobListing::active()
            ->where('company', '!=', 'Confidential')
            ->selectRaw('company, count(*) as total')
            ->groupBy('company')
            ->orderByDesc('total')
            ->limit($limit)
            ->pluck('total', 'company')
            ->all());
    }

    /**
     * @return array{jobs: int, companies: int, remote: int, today: int}
     */
    public function stats(): array
    {
        return Cache::flexible('facets.stats', self::TTL_SECONDS, fn () => [
            'jobs' => JobListing::active()->count(),
            'companies' => JobListing::active()->distinct()->count('company'),
            'remote' => JobListing::active()->where('work_mode', WorkMode::Remote)->count(),
            'today' => JobListing::active()->filter(['posted' => 1])->count(),
        ]);
    }

    /**
     * Counts for the home page "Top picks" tiles that are not plain category counts.
     *
     * @return array{flutter: int, india: int}
     */
    public function focusCounts(): array
    {
        return Cache::flexible('facets.focus', self::TTL_SECONDS, fn () => [
            'flutter' => JobListing::active()->whereHas('skills', fn ($skill) => $skill->where('slug', 'flutter'))->count(),
            'india' => JobListing::active()->where('is_india', true)->count(),
        ]);
    }

    /**
     * Read every count the site shows, so the saved ones are refreshed before a visitor needs them.
     */
    public function warm(): void
    {
        array_map($this->counts(...), ['work_mode', 'job_type', 'experience_level', 'category']);
        array_map($this->topSkills(...), [24, 30]);
        $this->topLocations(8);
        $this->topLocations(12);
        $this->topCompanies(12);
        $this->stats();
        $this->focusCounts();
    }
}
