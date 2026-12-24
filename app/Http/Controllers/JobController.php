<?php

namespace App\Http\Controllers;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\JobType;
use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Services\JobFacets;
use App\Services\JobSearch;
use App\Services\LandingPages;
use App\Services\RoleInsights;
use App\Services\SpellingSuggester;
use App\Services\VisitorCounter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JobController extends Controller
{
    private const SORT_ORDERS = ['recommended', 'newest', 'relevant', 'popular'];

    public function index(Request $request, JobFacets $facets, JobSearch $search, LandingPages $landings): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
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
            'sort' => ['nullable', Rule::in(self::SORT_ORDERS)],
        ]);

        // An old or mistyped link still gets results: drop the filters that aren't valid and say so.
        if ($validator->fails()) {
            $invalid = array_unique(array_map(fn (string $key) => Str::before($key, '.'), $validator->errors()->keys()));

            return redirect()->route('jobs.index', Arr::except($request->query(), [...$invalid, 'page']))
                ->with('status', 'Part of that search link wasn’t valid, so we left it out.');
        }

        $filters = $validator->validated();

        // A search that is exactly one of the landing pages moves there, so links and rankings collect on one URL.
        if ($landing = $landings->matching($filters)) {
            return redirect()->to(route('landing', ['landing' => $landing['slug'], ...$request->only(['sort', 'page'])]), 301);
        }

        return $this->listing($request, $filters, $facets, $search);
    }

    /**
     * A landing page: a fixed search with its own URL, heading, live facts and FAQ.
     */
    public function landing(Request $request, string $landing, JobFacets $facets, JobSearch $search, LandingPages $landings): View
    {
        $page = $landings->find($landing);

        abort_if($page === null, 404);

        // An unknown order is ignored. Redirecting "back", as failed validation does, could return here for ever.
        $sort = in_array($request->query('sort'), self::SORT_ORDERS, true) ? ['sort' => $request->query('sort')] : [];

        return $this->listing($request, [...$page['filters'], ...$sort], $facets, $search, [
            ...$page,
            'stats' => $landings->stats($landing),
            'indexable' => $landings->isIndexable($landing),
            'related' => $landings->related($landing),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>|null  $landing
     */
    private function listing(Request $request, array $filters, JobFacets $facets, JobSearch $search, ?array $landing = null): View
    {
        $sort = $filters['sort'] ?? (empty($filters['q']) ? 'recommended' : 'relevant');
        $jobs = $search->paginate($filters, $sort, 20)->withQueryString();

        $seo = $landing ? $this->landingSeo($request, $landing) : $this->listingSeo($request, $filters, $jobs->total());

        // Page numbers past the end have no jobs to index.
        if ($jobs->currentPage() > $jobs->lastPage()) {
            $seo['robots'] = 'noindex, follow';
        }

        return view('jobs.index', [
            'jobs' => $jobs,
            'spelling' => $jobs->total() === 0 ? app(SpellingSuggester::class)->suggest((string) ($filters['q'] ?? '')) : null,
            'defaultSort' => empty($filters['q']) ? 'recommended' : 'relevant',
            'filters' => $filters,
            'sort' => $sort,
            'landing' => $landing,
            'seo' => $seo,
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

    public function show(Request $request, JobListing $job, VisitorCounter $counter): View
    {
        abort_unless($job->isLive(), 410, 'This job is no longer available.');

        $counter->countJobView($request, $job);
        $job->load('skills');

        return view('jobs.show', [
            'job' => $job,
            'similar' => $this->similarJobs($job, 4),
            'companyJobs' => JobListing::active()->where('company', $job->company)->whereKeyNot($job->id)
                ->latest('posted_at')->limit(20)->get()->unique('title')->take(4),
            'canonicalJob' => $job->firstCopy(),
        ]);
    }

    public function insights(JobListing $job, RoleInsights $insights): View
    {
        abort_unless($job->isLive(), 410, 'This job is no longer available.');

        $job->load('skills');

        return view('jobs.insights', [
            'job' => $job,
            'insights' => $insights->for($job->category),
            'similar' => $this->similarJobs($job, 3),
            'categoryCount' => JobListing::active()->where('category', $job->category)->count(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $landing
     * @return array{canonical: string, robots: string}
     */
    private function landingSeo(Request $request, array $landing): array
    {
        $page = max(1, $request->integer('page', 1));

        return [
            'canonical' => route('landing', ['landing' => $landing['slug'], ...($page > 1 ? ['page' => $page] : [])]),
            'robots' => $landing['indexable'] ? 'index, follow, max-image-preview:large, max-snippet:-1' : 'noindex, follow',
        ];
    }

    /**
     * Index simple listing pages (one category, skill, type, work mode or company) that have
     * enough live jobs to be worth a search result; keep filter combinations and near-empty
     * pages out of the index so search engines don't crawl thousands of thin duplicates.
     *
     * @param  array<string, mixed>  $filters
     * @return array{canonical: string, robots: string}
     */
    private function listingSeo(Request $request, array $filters, int $total): array
    {
        $active = collect($filters)->except(['sort'])->filter(fn ($value) => $value !== null && $value !== '' && $value !== []);
        $isSimpleListing = $active->count() <= 1
            && $active->every(fn ($value, $key) => in_array($key, ['category', 'skills', 'type', 'mode', 'india', 'company'], true) && count((array) $value) === 1);

        if (! $isSimpleListing) {
            return ['canonical' => route('jobs.index'), 'robots' => 'noindex, follow'];
        }

        $page = max(1, $request->integer('page', 1));
        $canonical = route('jobs.index', [...$active->all(), ...($page > 1 ? ['page' => $page] : [])]);

        if ($active->isNotEmpty() && $total < ($active->has('company') ? LandingPages::MIN_INDEXABLE_COMPANY_JOBS : LandingPages::MIN_INDEXABLE_JOBS)) {
            return ['canonical' => $canonical, 'robots' => 'noindex, follow'];
        }

        return [
            'canonical' => $canonical,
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
