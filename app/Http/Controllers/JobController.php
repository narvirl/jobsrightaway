<?php

namespace App\Http\Controllers;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\JobType;
use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Services\JobFacets;
use App\Services\RoleInsights;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(Request $request, JobFacets $facets): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'array'],
            'type.*' => [Rule::enum(JobType::class)],
            'mode' => ['nullable', 'array'],
            'mode.*' => [Rule::enum(WorkMode::class)],
            'level' => ['nullable', 'array'],
            'level.*' => [Rule::enum(ExperienceLevel::class)],
            'category' => ['nullable', Rule::enum(JobCategory::class)],
            'skills' => ['nullable', 'array', 'max:5'],
            'skills.*' => ['string', 'max:40'],
            'posted' => ['nullable', 'integer', Rule::in([1, 3, 7, 14, 30])],
            'salary' => ['nullable', 'boolean'],
            'india' => ['nullable', 'boolean'],
            'company' => ['nullable', 'string', 'max:200'],
            'sort' => ['nullable', Rule::in(['recommended', 'newest', 'relevant', 'popular'])],
        ]);

        $sort = $filters['sort'] ?? (empty($filters['q']) ? 'recommended' : 'relevant');
        $query = JobListing::active()->filter($filters)->with('skills');

        match ($sort) {
            'popular' => $query->orderByDesc('views')->latest('posted_at'),
            'recommended' => $query->recommended(),
            'relevant' => $query
                ->orderByRaw('case when title like ? then 0 else 1 end', ['%'.($filters['q'] ?? '').'%'])
                ->latest('posted_at'),
            default => $query->latest('posted_at')->latest('id'),
        };

        return view('jobs.index', [
            'jobs' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
            'sort' => $sort,
            'seo' => $this->listingSeo($request, $filters),
            'facets' => [
                'category' => $facets->counts('category'),
                'job_type' => $facets->counts('job_type'),
                'work_mode' => $facets->counts('work_mode'),
                'experience_level' => $facets->counts('experience_level'),
            ],
            'skills' => $facets->topSkills(24),
            'locations' => $facets->topLocations(12),
        ]);
    }

    public function show(JobListing $job): View
    {
        abort_unless($job->is_active, 410, 'This job is no longer available.');

        $job->increment('views');
        $job->load('skills');

        return view('jobs.show', [
            'job' => $job,
            'similar' => $this->similarJobs($job, 4),
            'companyJobs' => JobListing::active()->where('company', $job->company)->whereKeyNot($job->id)
                ->latest('posted_at')->limit(4)->get(),
        ]);
    }

    public function insights(JobListing $job, RoleInsights $insights): View
    {
        abort_unless($job->is_active, 410, 'This job is no longer available.');

        $job->load('skills');

        return view('jobs.insights', [
            'job' => $job,
            'insights' => $insights->for($job->category),
            'similar' => $this->similarJobs($job, 3),
            'categoryCount' => JobListing::active()->where('category', $job->category)->count(),
        ]);
    }

    /**
     * Index simple landing pages (one category, skill, type or mode); keep filter combinations
     * out of the index so search engines don't crawl thousands of near-duplicate pages.
     *
     * @param  array<string, mixed>  $filters
     * @return array{canonical: string, robots: string}
     */
    private function listingSeo(Request $request, array $filters): array
    {
        $active = collect($filters)->except(['sort'])->filter(fn ($value) => $value !== null && $value !== '' && $value !== []);
        $isLanding = $active->count() <= 1
            && collect($active)->every(fn ($value, $key) => in_array($key, ['category', 'skills', 'type', 'mode', 'india'], true) && count((array) $value) === 1);

        if (! $isLanding) {
            return ['canonical' => route('jobs.index'), 'robots' => 'noindex, follow'];
        }

        $page = max(1, $request->integer('page', 1));

        return [
            'canonical' => route('jobs.index', [...$active->all(), ...($page > 1 ? ['page' => $page] : [])]),
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
        ];
    }

    /**
     * Jobs sharing the most skills with this one, falling back to the same category.
     *
     * @return Collection<int, JobListing>
     */
    private function similarJobs(JobListing $job, int $limit): Collection
    {
        $skillIds = $job->skills->pluck('id');

        return JobListing::active()
            ->with('skills')
            ->whereKeyNot($job->id)
            ->where('category', $job->category)
            ->when($skillIds->isNotEmpty(), fn ($query) => $query->withCount([
                'skills as shared_skills' => fn ($skills) => $skills->whereIn('skills.id', $skillIds),
            ])->orderByDesc('shared_skills'))
            ->latest('posted_at')
            ->limit($limit)
            ->get();
    }
}
