<?php

namespace App\Console\Commands;

use App\Enums\ReviewStatus;
use App\Models\JobListing;
use App\Services\HelpCenter;
use App\Services\LandingPages;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

#[Signature('seo:indexnow
    {--all : Submit every public page and live job, not only what changed since the last run}
    {--force : Submit even outside production}')]
#[Description('Tell IndexNow search engines (Bing, Yandex and others) which URLs changed')]
class SubmitIndexNow extends Command
{
    /** IndexNow accepts at most 10,000 URLs per request. */
    private const BATCH_SIZE = 10000;

    private const LAST_RUN_KEY = 'indexnow.last_submitted_at';

    public function handle(HelpCenter $helpCenter): int
    {
        $key = (string) config('seo.indexnow.key');

        if ($key === '' || ! config('seo.indexnow.enabled')) {
            $this->warn('IndexNow is switched off (no INDEXNOW_KEY, or INDEXNOW_ENABLED=false).');

            return self::SUCCESS;
        }

        if (! app()->isProduction() && ! $this->option('force')) {
            $this->warn('Not production: nothing submitted. Pass --force to submit anyway.');

            return self::SUCCESS;
        }

        $startedAt = now();
        $urls = $this->changedUrls($helpCenter)->unique()->values();

        if ($urls->isEmpty()) {
            $this->info('No changed URLs to submit.');

            return self::SUCCESS;
        }

        $host = parse_url(route('home'), PHP_URL_HOST);

        foreach ($urls->chunk(self::BATCH_SIZE) as $batch) {
            $response = Http::timeout(30)->acceptJson()->post(config('seo.indexnow.endpoint'), [
                'host' => $host,
                'key' => $key,
                'keyLocation' => route('indexnow.key'),
                'urlList' => $batch->values()->all(),
            ]);

            if (! $response->successful()) {
                $this->error("IndexNow rejected the batch: HTTP {$response->status()}.");
                $this->line("Sent host {$host} and keyLocation ".route('indexnow.key').'. Both must be the live site, and that URL must return only the key.');

                if ($reason = trim(Str::limit(strip_tags($response->body()), 300))) {
                    $this->line("IndexNow said: {$reason}");
                }

                return self::FAILURE;
            }
        }

        Cache::forever(self::LAST_RUN_KEY, $startedAt->toIso8601String());
        $this->info("Submitted {$urls->count()} URLs to IndexNow.");

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, string>
     */
    private function changedUrls(HelpCenter $helpCenter): Collection
    {
        $listingPages = collect([
            route('home'),
            route('jobs.index'),
            route('companies.index'),
            ...collect(app(LandingPages::class)->all())
                ->filter(fn (array $landing) => app(LandingPages::class)->isIndexable($landing['slug']))
                ->map(fn (array $landing) => route('landing', $landing['slug']))
                ->values(),
        ]);

        if ($this->option('all')) {
            $staticPages = collect([
                route('trends'),
                route('help.index'),
                ...collect($helpCenter->all())->map(fn (array $article) => route('help.show', $article['slug'])),
                route('employer.create'),
                route('about'),
                route('privacy'),
                route('terms'),
            ]);

            $jobs = JobListing::active()->indexable()->orderBy('id')->pluck('slug');

            return $listingPages->merge($staticPages)->merge($jobs->map(fn (string $slug) => route('jobs.show', $slug)));
        }

        $since = Carbon::parse(Cache::get(self::LAST_RUN_KEY, now()->subDay()->toIso8601String()));

        // Changed jobs, including ones that closed: their pages now answer 410 Gone.
        // Jobs with only a short teaser are noindex, so they are left out while they are live.
        // Employer posts still in review, or rejected, were never public, so they are left out.
        $jobs = JobListing::query()
            ->where('updated_at', '>=', $since)
            ->where(fn ($query) => $query->where('is_active', false)->orWhere(fn ($live) => $live->withFullDescription()))
            ->where(fn ($query) => $query->whereNull('review_status')->orWhereNotIn('review_status', [ReviewStatus::Pending, ReviewStatus::Rejected]))
            ->orderBy('id')
            ->pluck('slug');

        return $jobs->isEmpty() ? collect() : $listingPages->merge($jobs->map(fn (string $slug) => route('jobs.show', $slug)));
    }
}
