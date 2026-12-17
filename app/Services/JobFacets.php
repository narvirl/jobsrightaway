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
    private const TTL_SECONDS = 900;

    /**
     * @return array<string, int>
     */
    public function counts(string $column): array
    {
        return Cache::remember("facets.{$column}", self::TTL_SECONDS, fn () => JobListing::active()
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
        $rows = Cache::remember("facets.skills.{$limit}", self::TTL_SECONDS, fn () => DB::table('skills')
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
        return Cache::remember("facets.locations.{$limit}", self::TTL_SECONDS, fn () => JobListing::active()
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
        return Cache::remember("facets.companies.{$limit}", self::TTL_SECONDS, fn () => JobListing::active()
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
        return Cache::remember('facets.stats', self::TTL_SECONDS, fn () => [
            'jobs' => JobListing::active()->count(),
            'companies' => JobListing::active()->distinct()->count('company'),
            'remote' => JobListing::active()->where('work_mode', WorkMode::Remote)->count(),
            'today' => JobListing::active()->where('created_at', '>=', now()->subDay())->count(),
        ]);
    }

    /**
     * Counts for the home page "Top picks" tiles that are not plain category counts.
     *
     * @return array{flutter: int, india: int}
     */
    public function focusCounts(): array
    {
        return Cache::remember('facets.focus', self::TTL_SECONDS, fn () => [
            'flutter' => JobListing::active()->whereHas('skills', fn ($skill) => $skill->where('slug', 'flutter'))->count(),
            'india' => JobListing::active()->where('is_india', true)->count(),
        ]);
    }

    public function flush(): void
    {
        foreach (['work_mode', 'job_type', 'experience_level', 'category'] as $column) {
            Cache::forget("facets.{$column}");
        }
        foreach (['facets.skills.24', 'facets.skills.30', 'facets.locations.12', 'facets.companies.12', 'facets.stats', 'facets.focus'] as $key) {
            Cache::forget($key);
        }
    }
}
