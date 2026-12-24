<?php

namespace App\Services;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\WorkMode;
use App\Models\JobListing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Figures for the hiring trends page, counted from every live job on the site.
 */
class HiringTrends
{
    private const CACHE_KEY = 'hiring.trends';

    private const TTL_SECONDS = 21600;

    /** Fields with fewer live jobs than this are left out: their percentages would mean little. */
    private const MIN_FIELD_JOBS = 20;

    private const SKILLS_PER_FIELD = 6;

    public function __construct(private JobFacets $facets, private LandingPages $landings) {}

    /**
     * @return array{
     *     counted_at: string,
     *     jobs: int,
     *     new_this_week: int,
     *     remote_share: int,
     *     salary_share: int,
     *     fields: list<array{category: string, jobs: int, remote: int, salary: int, entry: int, senior: int}>,
     *     levels: array<string, int>,
     *     modes: array<string, int>,
     *     skills: list<array{name: string, slug: string, total: int}>,
     *     field_skills: array<string, list<array{name: string, share: int}>>,
     *     places: list<array{slug: string, name: string, jobs: int}>
     * }
     */
    public function all(): array
    {
        return Cache::flexible(self::CACHE_KEY, [self::TTL_SECONDS, 86400], function () {
            $rows = $this->fieldRows();
            $jobs = $rows->sum('jobs');
            $fields = $rows
                ->filter(fn (array $row) => $row['jobs'] >= self::MIN_FIELD_JOBS && $row['category'] !== JobCategory::Other->value)
                ->map(fn (array $row) => [
                    'category' => $row['category'],
                    'jobs' => $row['jobs'],
                    'remote' => $this->percent($row['remote'], $row['jobs']),
                    'salary' => $this->percent($row['salary'], $row['jobs']),
                    'entry' => $this->percent($row['entry'], $row['jobs']),
                    'senior' => $this->percent($row['senior'], $row['jobs']),
                ])
                ->values();

            return [
                'counted_at' => now()->toIso8601String(),
                'jobs' => $jobs,
                'new_this_week' => JobListing::active()->where('created_at', '>=', now()->subWeek())->count(),
                'remote_share' => $this->percent($rows->sum('remote'), $jobs),
                'salary_share' => $this->percent($rows->sum('salary'), $jobs),
                'fields' => $fields->all(),
                'levels' => $this->shares($this->facets->counts('experience_level'), $jobs),
                'modes' => $this->shares($this->facets->counts('work_mode'), $jobs),
                'skills' => array_map(fn (object $skill) => (array) $skill, $this->facets->topSkills(24)),
                'field_skills' => $this->fieldSkills($fields->pluck('jobs', 'category')->all()),
                'places' => array_slice($this->landings->places(), 0, 15),
            ];
        });
    }

    /**
     * Live jobs per field, with how many are remote, name a salary, or suit each end of the ladder.
     *
     * @return Collection<int, array{category: string, jobs: int, remote: int, salary: int, entry: int, senior: int}>
     */
    private function fieldRows(): Collection
    {
        return JobListing::active()
            ->toBase()
            ->selectRaw('category, count(*) as jobs')
            ->selectRaw('sum(case when work_mode = ? then 1 else 0 end) as remote', [WorkMode::Remote->value])
            ->selectRaw("sum(case when salary is not null and salary != '' then 1 else 0 end) as salary")
            ->selectRaw('sum(case when experience_level = ? then 1 else 0 end) as entry', [ExperienceLevel::Entry->value])
            ->selectRaw('sum(case when experience_level in (?, ?) then 1 else 0 end) as senior', [ExperienceLevel::Senior->value, ExperienceLevel::Lead->value])
            ->groupBy('category')
            ->orderByDesc('jobs')
            ->get()
            ->map(fn (object $row) => [
                'category' => (string) $row->category,
                'jobs' => (int) $row->jobs,
                'remote' => (int) $row->remote,
                'salary' => (int) $row->salary,
                'entry' => (int) $row->entry,
                'senior' => (int) $row->senior,
            ]);
    }

    /**
     * The skills named most often in each field, as a share of that field's jobs.
     *
     * @param  array<string, int>  $fieldJobs
     * @return array<string, list<array{name: string, share: int}>>
     */
    private function fieldSkills(array $fieldJobs): array
    {
        return DB::table('job_listing_skill')
            ->join('skills', 'skills.id', '=', 'job_listing_skill.skill_id')
            ->join('job_listings', 'job_listings.id', '=', 'job_listing_skill.job_listing_id')
            ->whereIn('job_listings.id', JobListing::active()->select('id'))
            ->whereIn('job_listings.category', array_keys($fieldJobs))
            ->select('job_listings.category', 'skills.name', DB::raw('count(*) as total'))
            ->groupBy('job_listings.category', 'skills.id', 'skills.name')
            ->orderByDesc('total')
            ->get()
            ->groupBy('category')
            ->map(fn ($skills, string $category) => $skills
                ->take(self::SKILLS_PER_FIELD)
                ->map(fn (object $skill) => ['name' => $skill->name, 'share' => $this->percent((int) $skill->total, $fieldJobs[$category])])
                ->filter(fn (array $skill) => $skill['share'] > 0)
                ->values()
                ->all())
            ->filter()
            ->all();
    }

    /**
     * @param  array<string, int>  $counts
     * @return array<string, int>
     */
    private function shares(array $counts, int $total): array
    {
        return array_map(fn (int $count) => $this->percent($count, $total), $counts);
    }

    private function percent(int $part, int $total): int
    {
        return $total > 0 ? (int) round($part / $total * 100) : 0;
    }
}
