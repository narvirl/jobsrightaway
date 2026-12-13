<?php

namespace App\Http\Controllers;

use App\Enums\JobCategory;
use App\Models\JobListing;
use App\Services\JobFacets;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    private const JOBS_PER_SITEMAP = 5000;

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

    public function robots(): Response
    {
        $rules = app()->isProduction()
            ? ['Allow: /', 'Disallow: /profile/', 'Disallow: /alerts/', 'Disallow: /account', 'Disallow: /admin', 'Disallow: /jobs/*/go', 'Disallow: /jobs/*/apply', 'Disallow: /*?*page=', 'Disallow: /*?*sort=']
            : ['Disallow: /'];

        return $this->text(implode("\n", [
            'User-agent: *',
            ...$rules,
            '',
            'Sitemap: '.route('sitemap'),
        ])."\n");
    }

    /**
     * Sitemap index pointing at the static-pages sitemap and one sitemap per 5,000 jobs.
     */
    public function index(): Response
    {
        $xml = Cache::remember('sitemap.index', 3600, function () {
            $jobCount = JobListing::active()->count();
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

    public function pages(JobFacets $facets): Response
    {
        $xml = Cache::remember('sitemap.pages', 3600, function () use ($facets) {
            $urls = [
                ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
                ['loc' => route('jobs.index'), 'priority' => '0.9', 'changefreq' => 'hourly'],
                ['loc' => route('jobs.index', ['mode' => ['remote']]), 'priority' => '0.8', 'changefreq' => 'daily'],
                ['loc' => route('companies.index'), 'priority' => '0.7', 'changefreq' => 'daily'],
                ['loc' => route('about'), 'priority' => '0.3', 'changefreq' => 'monthly'],
                ['loc' => route('privacy'), 'priority' => '0.2', 'changefreq' => 'monthly'],
                ['loc' => route('terms'), 'priority' => '0.2', 'changefreq' => 'monthly'],
            ];

            foreach (array_keys($facets->counts('category')) as $category) {
                if ($category !== JobCategory::Other->value) {
                    $urls[] = ['loc' => route('jobs.index', ['category' => $category]), 'priority' => '0.8', 'changefreq' => 'daily'];
                }
            }

            foreach ($facets->topSkills(30) as $skill) {
                $urls[] = ['loc' => route('jobs.index', ['skills' => [$skill->slug]]), 'priority' => '0.7', 'changefreq' => 'daily'];
            }

            return view('sitemap.urls', ['urls' => $urls])->render();
        });

        return $this->xml($xml);
    }

    public function jobs(int $page): Response
    {
        $xml = Cache::remember("sitemap.jobs.{$page}", 3600, function () use ($page) {
            $jobs = JobListing::active()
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
