<?php

namespace App\Services;

use App\Enums\JobCategory;
use App\Enums\WorkMode;
use App\Models\JobListing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Clean, indexable URLs for the searches people actually type ("remote Flutter jobs",
 * "AI jobs in India", "jobs in Germany"). Each landing page is a fixed set of jobs filters
 * with its own heading, a short intro built from live numbers, and FAQ answers taken from the same numbers.
 */
class LandingPages
{
    /** A landing page with fewer live jobs than this is served but kept out of the index. */
    public const MIN_INDEXABLE_JOBS = 3;

    /** A company page with fewer live jobs than this is served but kept out of the index. */
    public const MIN_INDEXABLE_COMPANY_JOBS = 10;

    /** Fresh for 15 minutes; for a day after that the old numbers are served while one request recounts them. */
    private const STATS_TTL_SECONDS = [900, 86400];

    /** URL base and search wording for each category. */
    private const CATEGORIES = [
        'ai' => ['slug' => 'ai-jobs', 'phrase' => 'AI and machine learning jobs'],
        'mobile' => ['slug' => 'mobile-developer-jobs', 'phrase' => 'mobile app developer jobs'],
        'engineering' => ['slug' => 'software-engineering-jobs', 'phrase' => 'software engineering jobs'],
        'data' => ['slug' => 'data-jobs', 'phrase' => 'data science and analytics jobs'],
        'devops' => ['slug' => 'devops-jobs', 'phrase' => 'DevOps and cloud jobs'],
        'management' => ['slug' => 'tech-management-jobs', 'phrase' => 'engineering manager and tech lead jobs'],
        'design' => ['slug' => 'design-jobs', 'phrase' => 'UI and UX design jobs'],
        'product' => ['slug' => 'product-manager-jobs', 'phrase' => 'product manager jobs'],
        'qa' => ['slug' => 'qa-testing-jobs', 'phrase' => 'QA and software testing jobs'],
        'security' => ['slug' => 'cyber-security-jobs', 'phrase' => 'cyber security jobs'],
        'marketing' => ['slug' => 'marketing-jobs', 'phrase' => 'marketing jobs'],
        'sales' => ['slug' => 'sales-jobs', 'phrase' => 'sales jobs'],
        'support' => ['slug' => 'customer-support-jobs', 'phrase' => 'customer support jobs'],
    ];

    /** Categories that also get "remote ..." and "... in India" pages. */
    private const COMBINED_CATEGORIES = ['ai', 'mobile', 'engineering', 'data', 'devops', 'management', 'qa'];

    /** Skill slug (as stored) => [display name, URL word, role words (default "developer")], for skill pages. */
    private const SKILLS = [
        'flutter' => ['Flutter', 'flutter'], 'react' => ['React', 'react'], 'python' => ['Python', 'python'],
        'java' => ['Java', 'java'], 'javascript' => ['JavaScript', 'javascript'], 'typescript' => ['TypeScript', 'typescript'],
        'android' => ['Android', 'android'], 'ios' => ['iOS', 'ios'], 'kotlin' => ['Kotlin', 'kotlin'], 'go' => ['Go', 'golang'],
        'selenium' => ['Selenium', 'selenium', 'testing'], 'playwright' => ['Playwright', 'playwright', 'testing'], 'appium' => ['Appium', 'appium', 'testing'],
    ];

    /** Skills that also get "remote ..." and "... in India" pages. */
    private const COMBINED_SKILLS = ['flutter', 'react', 'python', 'android'];

    /** @var array<string, array{slug: string, phrase: string, h1: string, title: string, filters: array<string, mixed>, group: string}>|null */
    private ?array $pages = null;

    /**
     * @return array<string, array{slug: string, phrase: string, h1: string, title: string, filters: array<string, mixed>, group: string}>
     */
    public function all(): array
    {
        return $this->pages ??= $this->build();
    }

    /**
     * @return list<string>
     */
    public function slugs(): array
    {
        return array_keys($this->all());
    }

    /**
     * @return array{slug: string, phrase: string, h1: string, title: string, filters: array<string, mixed>, group: string}|null
     */
    public function find(string $slug): ?array
    {
        return $this->all()[$slug] ?? null;
    }

    /**
     * The landing page whose filters are exactly these jobs-page filters, if there is one.
     *
     * @param  array<string, mixed>  $filters
     * @return array{slug: string, phrase: string, h1: string, title: string, filters: array<string, mixed>, group: string}|null
     */
    public function matching(array $filters): ?array
    {
        $wanted = $this->normalise($filters);

        if ($wanted === []) {
            return null;
        }

        foreach ($this->all() as $page) {
            if ($this->normalise($page['filters']) === $wanted) {
                return $page;
            }
        }

        return null;
    }

    /**
     * The clean landing URL for these filters when one exists, otherwise the jobs search URL.
     *
     * @param  array<string, mixed>  $filters
     */
    public function url(array $filters): string
    {
        $page = $this->matching($filters);

        return $page ? route('landing', $page['slug']) : route('jobs.index', $filters);
    }

    /**
     * Landing pages that fit one job, for "browse more" links on its page.
     *
     * @return list<array{slug: string, phrase: string, h1: string, title: string, filters: array<string, mixed>, group: string}>
     */
    public function forJob(JobListing $job, int $limit = 6): array
    {
        $candidates = [['category' => $job->category?->value]];

        foreach (app(JobPlaces::class)->placesFor($job->location) as $place) {
            $candidates[] = $this->placeFilters($place);
        }

        if ($job->work_mode === WorkMode::Remote) {
            $candidates[] = ['category' => $job->category?->value, 'mode' => [WorkMode::Remote->value]];
        }
        if ($job->is_india) {
            $candidates[] = ['category' => $job->category?->value, 'india' => true];
        }
        foreach ($job->relationLoaded('skills') ? $job->skills : [] as $skill) {
            $candidates[] = ['skills' => [$skill->slug]];
            $candidates[] = $job->work_mode === WorkMode::Remote ? ['skills' => [$skill->slug], 'mode' => [WorkMode::Remote->value]] : ['skills' => [$skill->slug], 'india' => true];
        }
        $candidates[] = $job->work_mode === WorkMode::Remote ? ['mode' => [WorkMode::Remote->value]] : ['india' => true];

        return collect($candidates)
            ->map(fn (array $filters) => $this->matching($filters))
            ->filter()
            ->unique('slug')
            ->filter(fn (array $page) => $this->isIndexable($page['slug']))
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * URL of the landing page for a category, if it has one.
     */
    public function urlForCategory(JobCategory $category): ?string
    {
        $slug = self::CATEGORIES[$category->value]['slug'] ?? null;

        return $slug ? route('landing', $slug) : null;
    }

    /**
     * Live numbers for a landing page: open jobs, companies, the busiest companies and locations.
     *
     * @return array{jobs: int, companies: int, remote: int, top_companies: list<string>, top_locations: list<string>, newest: ?string}
     */
    public function stats(string $slug): array
    {
        $filters = $this->find($slug)['filters'] ?? [];

        return Cache::flexible("landing.stats.{$slug}", self::STATS_TTL_SECONDS, function () use ($filters) {
            $query = fn () => JobListing::active()->filter($filters);

            return [
                'jobs' => $query()->count(),
                'companies' => $query()->distinct()->count('company'),
                'remote' => $query()->where('work_mode', WorkMode::Remote)->count(),
                'top_companies' => $query()->where('company', '!=', 'Confidential')
                    ->selectRaw('company, count(*) as total')->groupBy('company')->orderByDesc('total')->limit(5)
                    ->pluck('company')->all(),
                'top_locations' => $query()->whereNotNull('location')->where('work_mode', '!=', WorkMode::Remote)
                    ->whereRaw('length(location) between 3 and 40')
                    ->selectRaw('location, count(*) as total')->groupBy('location')->orderByDesc('total')->limit(5)
                    ->pluck('location')->all(),
                'newest' => ($newest = $query()->max('posted_at')) ? (string) $newest : null,
            ];
        });
    }

    public function isIndexable(string $slug): bool
    {
        return ($this->counts()[$slug] ?? 0) >= self::MIN_INDEXABLE_JOBS;
    }

    /**
     * Live job count for every landing page, in one cached map, so menus, the sitemap and
     * "related" links can check them all without computing each page's full stats.
     *
     * @return array<string, int>
     */
    public function counts(): array
    {
        return Cache::flexible('landing.counts', self::STATS_TTL_SECONDS, fn () => collect($this->all())
            ->map(fn (array $page) => JobListing::active()->filter($page['filters'])->count())
            ->all());
    }

    /**
     * Landing pages in the same family (same category or skill, or the same remote/India angle).
     *
     * @return list<array{slug: string, phrase: string, h1: string, title: string, filters: array<string, mixed>, group: string}>
     */
    public function related(string $slug, int $limit = 8): array
    {
        $page = $this->find($slug);

        if (! $page) {
            return [];
        }

        return collect($this->all())
            ->except($slug)
            ->sortByDesc(fn (array $other) => ($other['group'] === $page['group'] ? 2 : 0)
                + (array_intersect_key($other['filters'], $page['filters']) !== [] ? 1 : 0))
            ->filter(fn (array $other) => $this->isIndexable($other['slug']))
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Country and city pages with enough live jobs, busiest first, with their job counts.
     *
     * @return list<array{slug: string, name: string, jobs: int}>
     */
    public function places(): array
    {
        $counts = $this->counts();

        return collect(JobPlaces::all())
            ->map(fn (array $place, string $slug) => [
                'slug' => "jobs-in-{$slug}",
                'name' => Str::after($place['name'], 'the '),
                'jobs' => $counts["jobs-in-{$slug}"] ?? 0,
            ])
            ->filter(fn (array $place) => $place['jobs'] >= self::MIN_INDEXABLE_JOBS)
            ->sortByDesc('jobs')
            ->values()
            ->all();
    }

    /**
     * Pages linked from the footer and home page: the broad pages and the priority searches.
     *
     * @return list<array{slug: string, phrase: string, h1: string, title: string, filters: array<string, mixed>, group: string}>
     */
    public function popular(): array
    {
        return collect(['remote-jobs', 'jobs-in-india', 'jobs-in-germany', 'jobs-in-singapore', 'remote-flutter-jobs', 'ai-jobs', 'remote-ai-jobs', 'flutter-jobs-in-india', 'software-engineering-jobs-in-india', 'tech-management-jobs'])
            ->map(fn (string $slug) => $this->find($slug))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, array{slug: string, phrase: string, h1: string, title: string, filters: array<string, mixed>, group: string}>
     */
    private function build(): array
    {
        $pages = [];
        $add = function (string $slug, string $phrase, array $filters, string $group) use (&$pages): void {
            $h1 = preg_match('/^[a-z][A-Z]/', $phrase) ? $phrase : ucfirst($phrase);
            $pages[$slug] = ['slug' => $slug, 'phrase' => $phrase, 'h1' => $h1, 'title' => $h1, 'filters' => $filters, 'group' => $group];
        };

        $add('remote-jobs', 'remote tech jobs', ['mode' => [WorkMode::Remote->value]], 'remote');
        $add('jobs-in-india', 'tech jobs in India', ['india' => true], 'india');

        foreach (JobPlaces::all() as $place => ['name' => $name]) {
            $add("jobs-in-{$place}", "tech jobs in {$name}", $this->placeFilters($place), 'place');
        }

        $add('internships', 'tech internships', ['type' => ['internship']], 'type');

        foreach (self::CATEGORIES as $category => ['slug' => $slug, 'phrase' => $phrase]) {
            $add($slug, $phrase, ['category' => $category], "category:{$category}");

            if (in_array($category, self::COMBINED_CATEGORIES, true)) {
                $add("remote-{$slug}", "remote {$phrase}", ['category' => $category, 'mode' => [WorkMode::Remote->value]], "category:{$category}");
                $add("{$slug}-in-india", "{$phrase} in India", ['category' => $category, 'india' => true], "category:{$category}");
            }
        }

        foreach (self::SKILLS as $skill => $details) {
            [$name, $word] = $details;
            $role = $details[2] ?? 'developer';
            $add("{$word}-jobs", "{$name} {$role} jobs", ['skills' => [$skill]], "skill:{$skill}");

            if (in_array($skill, self::COMBINED_SKILLS, true)) {
                $add("remote-{$word}-jobs", "remote {$name} {$role} jobs", ['skills' => [$skill], 'mode' => [WorkMode::Remote->value]], "skill:{$skill}");
                $add("{$word}-jobs-in-india", "{$name} {$role} jobs in India", ['skills' => [$skill], 'india' => true], "skill:{$skill}");
            }
        }

        return $pages;
    }

    /**
     * @return array{location: string}
     */
    private function placeFilters(string $place): array
    {
        return ['location' => Str::after(JobPlaces::all()[$place]['name'], 'the ')];
    }

    /**
     * Filters in a comparable form: empty values dropped, lists sorted, booleans as "1".
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function normalise(array $filters): array
    {
        $normalised = [];

        foreach ($filters as $key => $value) {
            if ($key === 'sort' || $key === 'page' || $value === null || $value === '' || $value === [] || $value === false) {
                continue;
            }

            if ($key === 'india' || $key === 'salary') {
                if (! filter_var($value, FILTER_VALIDATE_BOOL)) {
                    continue;
                }
                $value = '1';
            } elseif ($key === 'location') {
                $value = JobPlaces::resolve((string) $value) ?? (string) $value;
            } elseif (is_array($value)) {
                $value = array_map('strval', $value);
                sort($value);
            } else {
                $value = (string) $value;
            }

            $normalised[$key] = $value;
        }

        ksort($normalised);

        return $normalised;
    }
}
