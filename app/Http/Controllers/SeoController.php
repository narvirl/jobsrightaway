<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Services\HelpCenter;
use App\Services\JobFacets;
use App\Services\LandingPages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SeoController extends Controller
{
    private const JOBS_PER_SITEMAP = 5000;

    private const MAX_COMPANY_PAGES = 1000;

    /**
     * Authorised Digital Sellers file. Built from ADSENSE_CLIENT plus any extra seller lines.
     */
    public function adsTxt(): Response
    {
        $lines = [];

        if ($client = config('ads.adsense_client')) {
            $lines[] = 'google.com, '.str_replace('ca-', '', $client).', DIRECT, f08c47fec0942fa0';
        }

        array_push($lines, ...config('ads.ads_txt_extra'));

        if ($lines === []) {
            $lines[] = '# No authorised digital sellers configured.';
        }

        return $this->text(implode("\n", $lines)."\n");
    }

    /**
     * Crawlers that are named so it is explicit they are welcome: search engines and the AI
     * assistants that cite pages in answers. They share the same rules as every other bot.
     */
    private const WELCOME_CRAWLERS = [
        'Googlebot', 'Bingbot', 'OAI-SearchBot', 'OAISearchBot', 'ChatGPT-User', 'GPTBot',
        'PerplexityBot', 'Perplexity-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'Google-Extended', 'Applebot',
    ];

    public function robots(): Response
    {
        if (! app()->isProduction()) {
            return $this->text(implode("\n", ['User-agent: *', 'Disallow: /', '', 'Sitemap: '.route('sitemap')])."\n");
        }

        $rules = [
            ...(config('seo.content_signal') ? ['Content-Signal: '.config('seo.content_signal')] : []),
            'Allow: /',
            // Accounts, sign-in and personal pages.
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /logout',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /profile/',
            'Disallow: /alerts/',
            // Apply hand-offs to employer sites.
            'Disallow: /jobs/*/go',
            'Disallow: /jobs/*/apply',
            // Search results, autocomplete endpoints and endless filter combinations.
            'Disallow: /search/',
            'Disallow: /*?q=',
            'Disallow: /*&q=',
            'Disallow: /*?*sort=',
            'Disallow: /*?*location=',
        ];

        $lines = [
            ...array_map(fn (string $agent) => "User-agent: {$agent}", self::WELCOME_CRAWLERS),
            'User-agent: *',
            ...$rules,
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return $this->text(implode("\n", $lines)."\n");
    }

    /**
     * IndexNow ownership file: the key, served at /{key}.txt.
     */
    public function indexNowKey(): Response
    {
        return $this->text((string) config('seo.indexnow.key'));
    }

    /**
     * Sitemap index pointing at the static-pages sitemap and one sitemap per 5,000 jobs.
     */
    public function index(): Response
    {
        $xml = Cache::remember('sitemap.index', 3600, function () {
            $jobCount = JobListing::active()->indexable()->count();
            $lastmod = JobListing::active()->max('updated_at');

            return view('sitemap.index', [
                'pagesUrl' => route('sitemap.pages'),
                'jobSitemaps' => collect(range(1, max(1, (int) ceil($jobCount / self::JOBS_PER_SITEMAP))))
                    ->map(fn (int $page) => route('sitemap.jobs', $page)),
                'lastmod' => $lastmod ? date(DATE_ATOM, strtotime($lastmod)) : now()->toAtomString(),
            ])->render();
        });

        return $this->xml($xml);
    }

    public function pages(JobFacets $facets, HelpCenter $helpCenter, LandingPages $landings): Response
    {
        $xml = Cache::remember('sitemap.pages', 3600, function () use ($facets, $helpCenter, $landings) {
            $jobsChanged = $this->latestJobChange();
            $pageChanged = fn (string $route) => Carbon::parse(config("seo.pages_updated.{$route}"))->toAtomString();

            $urls = [
                ['loc' => route('home'), 'lastmod' => $jobsChanged, 'priority' => '1.0', 'changefreq' => 'daily'],
                ['loc' => route('jobs.index'), 'lastmod' => $jobsChanged, 'priority' => '0.9', 'changefreq' => 'hourly'],
                ['loc' => route('companies.index'), 'lastmod' => $jobsChanged, 'priority' => '0.7', 'changefreq' => 'daily'],
                ['loc' => route('employer.create'), 'lastmod' => $pageChanged('employer.create'), 'priority' => '0.5', 'changefreq' => 'monthly'],
                ['loc' => route('help.index'), 'lastmod' => $helpCenter->lastUpdated()->toAtomString(), 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['loc' => route('trends'), 'lastmod' => $jobsChanged, 'priority' => '0.8', 'changefreq' => 'daily'],
                ['loc' => route('about'), 'lastmod' => $pageChanged('about'), 'priority' => '0.3', 'changefreq' => 'monthly'],
                ['loc' => route('contact'), 'lastmod' => $pageChanged('contact'), 'priority' => '0.3', 'changefreq' => 'monthly'],
                ['loc' => route('privacy'), 'lastmod' => $pageChanged('privacy'), 'priority' => '0.2', 'changefreq' => 'monthly'],
                ['loc' => route('terms'), 'lastmod' => $pageChanged('terms'), 'priority' => '0.2', 'changefreq' => 'monthly'],
            ];

            foreach ($helpCenter->all() as $article) {
                $urls[] = ['loc' => route('help.show', $article['slug']), 'lastmod' => Carbon::parse($article['updated'])->toAtomString(), 'priority' => '0.6', 'changefreq' => 'monthly'];
            }

            foreach ($landings->all() as $landing) {
                if ($landings->isIndexable($landing['slug'])) {
                    $urls[] = ['loc' => route('landing', $landing['slug']), 'lastmod' => $this->latestJobChange(fn ($query) => $query->filter($landing['filters'])), 'priority' => '0.8', 'changefreq' => 'daily'];
                }
            }

            // Skills without their own landing page keep their search URL.
            foreach ($facets->topSkills(30) as $skill) {
                if ($skill->total >= LandingPages::MIN_INDEXABLE_JOBS && ! $landings->matching(['skills' => [$skill->slug]])) {
                    $urls[] = ['loc' => route('jobs.index', ['skills' => [$skill->slug]]), 'lastmod' => $jobsChanged, 'priority' => '0.6', 'changefreq' => 'daily'];
                }
            }

            // Company pages that are indexed: enough live jobs to be worth a search result.
            JobListing::active()
                ->where('company', '!=', 'Confidential')
                ->selectRaw('company, count(*) as total, max(updated_at) as latest')
                ->groupBy('company')
                ->havingRaw('count(*) >= ?', [LandingPages::MIN_INDEXABLE_COMPANY_JOBS])
                ->orderByDesc('total')
                ->limit(self::MAX_COMPANY_PAGES)
                ->get()
                ->each(function (JobListing $row) use (&$urls) {
                    $urls[] = ['loc' => route('jobs.index', ['company' => $row->company]), 'lastmod' => Carbon::parse($row->latest)->toAtomString(), 'priority' => '0.5', 'changefreq' => 'daily'];
                });

            return view('sitemap.urls', ['urls' => $urls])->render();
        });

        return $this->xml($xml);
    }

    public function jobs(int $page): Response
    {
        $xml = Cache::remember("sitemap.jobs.{$page}", 3600, function () use ($page) {
            $jobs = JobListing::active()
                ->indexable()
                ->orderBy('id')
                ->forPage($page, self::JOBS_PER_SITEMAP)
                ->get(['slug', 'updated_at']);

            abort_if($jobs->isEmpty() && $page > 1, 404);

            return view('sitemap.urls', [
                'urls' => $jobs->map(fn (JobListing $job) => [
                    'loc' => route('jobs.show', $job),
                    'lastmod' => $job->updated_at->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                ])->all(),
            ])->render();
        });

        return $this->xml($xml);
    }

    /**
     * A short, link-first summary of the site for AI assistants (https://llmstxt.org).
     * Built on each request from the same routes and help articles as the site, so it never drifts.
     */
    public function llmsText(HelpCenter $helpCenter, LandingPages $landings): Response
    {
        $name = config('seo.name');
        $link = fn (string $label, string $url, string $note) => "- [{$label}]({$url}): {$note}";

        $lines = [
            "# {$name}",
            '',
            "> {$name} (also written Jobs Right Away) is a free job search website. It collects tech and professional job openings from company career pages, applicant tracking systems and public job boards every day, and makes them searchable by skill, location, job type, work mode and experience level. It focuses on remote roles and jobs in India. Job seekers apply on the employer's own site; employers can post jobs for free after a quick review.",
            '',
            '## Key pages',
            $link('Home', route('home'), 'latest and recommended jobs, top skills, companies and locations'),
            $link('All jobs', route('jobs.index'), 'search and filter every live job'),
            $link('Remote jobs', route('landing', 'remote-jobs'), 'remote roles, many open worldwide'),
            $link('Jobs in India', route('landing', 'jobs-in-india'), 'roles based in Indian cities'),
            $link('Jobs posted today', route('jobs.index', ['posted' => 1]), 'only the newest listings'),
            $link('Internships', route('landing', 'internships'), 'internship roles'),
            $link('Hiring trends', route('trends'), 'live figures from every listing: open roles by field, remote share, published salaries, top skills and countries'),
            $link('Companies hiring', route('companies.index'), 'employers with open roles'),
            $link('Job alerts', route('profile.step', 1), 'free daily or weekly emails matched to your skills'),
            $link('Post a job', route('employer.create'), 'free job posting for employers'),
            $link('About', route('about'), 'what the site does and how listings are collected'),
            $link('Contact', route('contact'), 'email '.config('seo.contact_email').' for help, corrections or partnerships'),
            '',
            '## For AI agents',
            '',
            'Every public page is also available as Markdown: request it with the header `Accept: text/markdown`. Job searches take the same query parameters as the site, for example '.route('jobs.index', ['q' => 'flutter', 'location' => 'remote']).'.',
            '',
            '## Help articles',
            ...array_map(fn (array $article) => $link($article['question'], route('help.show', $article['slug']), Str::limit($article['description'], 140)), array_values($helpCenter->all())),
            '',
            '## Popular job searches',
            ...collect($landings->all())
                ->reject(fn (array $landing) => in_array($landing['slug'], ['remote-jobs', 'jobs-in-india', 'internships'], true))
                ->filter(fn (array $landing) => $landings->isIndexable($landing['slug']))
                ->map(fn (array $landing) => $link($landing['h1'], route('landing', $landing['slug']), number_format($landings->counts()[$landing['slug']]).' live '.$landing['phrase'].', updated daily'))
                ->values()
                ->all(),
            '',
            '## Optional',
            $link('Sitemap', route('sitemap'), 'every public page and live job URL'),
            $link('Privacy policy', route('privacy'), 'what personal data is stored and why'),
            $link('Terms', route('terms'), 'terms of use'),
        ];

        return $this->text(implode("\n", $lines)."\n");
    }

    /**
     * Most recent change to any live job (optionally narrowed), as an ISO 8601 date.
     *
     * @param  (callable(Builder<JobListing>): mixed)|null  $scope
     */
    private function latestJobChange(?callable $scope = null): string
    {
        $latest = JobListing::active()->when($scope, $scope)->max('updated_at');

        return $latest ? Carbon::parse($latest)->toAtomString() : now()->toAtomString();
    }

    private function text(string $body): Response
    {
        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function xml(string $body): Response
    {
        return response($body, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
