<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sponsored job listings from Jooble's partner API, paid per click.
 * Results are cached per search and calls are capped per day to stay under Jooble's quota.
 */
class JoobleJobs
{
    public function isEnabled(): bool
    {
        return filled(config('services.jooble.key'));
    }

    /**
     * @return list<array{title: string, company: string, location: string, salary: string, snippet: string, link: string}>
     */
    public function search(?string $keywords = null, ?string $location = null, int $limit = 3): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $keywords = Str::of($keywords ?: config('services.jooble.keywords'))->lower()->squish()->limit(60, '')->toString();
        $location = Str::of($location ?: config('services.jooble.location'))->lower()->squish()->limit(60, '')->toString();
        $cacheKey = 'jooble.'.md5("{$keywords}|{$location}");

        $jobs = Cache::get($cacheKey);

        if ($jobs === null) {
            if (! $this->reserveDailyCall()) {
                return [];
            }

            $jobs = $this->fetch($keywords, $location);

            // On failure, cache an empty result briefly so a Jooble outage doesn't slow every page.
            Cache::put($cacheKey, $jobs ?? [], $jobs === null ? now()->addMinutes(10) : now()->addMinutes(config('services.jooble.cache_minutes')));
        }

        return array_slice($jobs ?? [], 0, $limit);
    }

    /**
     * Count today's API calls (Jooble's quota resets at midnight UTC) and refuse once the limit is reached.
     */
    private function reserveDailyCall(): bool
    {
        $counterKey = 'jooble.calls.'.now('UTC')->toDateString();

        Cache::add($counterKey, 0, now('UTC')->endOfDay());

        return Cache::increment($counterKey) <= config('services.jooble.daily_limit');
    }

    /**
     * @return list<array{title: string, company: string, location: string, salary: string, snippet: string, link: string}>|null
     */
    private function fetch(string $keywords, string $location): ?array
    {
        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->post('https://'.config('services.jooble.host').'/api/'.config('services.jooble.key'), [
                    'keywords' => $keywords,
                    'location' => $location,
                    'ResultOnPage' => 10,
                ]);

            if (! $response->successful()) {
                Log::warning('Jooble API request failed', ['status' => $response->status(), 'host' => config('services.jooble.host')]);

                return null;
            }

            return collect($response->json('jobs', []))
                ->filter(fn (mixed $job) => is_array($job) && filled($job['title'] ?? null) && Str::startsWith($job['link'] ?? '', 'https://'))
                ->map(fn (array $job) => [
                    'title' => Str::limit(strip_tags((string) $job['title']), 120),
                    'company' => strip_tags((string) ($job['company'] ?? '')),
                    'location' => strip_tags((string) ($job['location'] ?? '')),
                    'salary' => strip_tags((string) ($job['salary'] ?? '')),
                    'snippet' => Str::limit(html_entity_decode(strip_tags((string) ($job['snippet'] ?? ''))), 160),
                    'link' => (string) $job['link'],
                ])
                ->values()
                ->all();
        } catch (Throwable $exception) {
            Log::warning('Jooble API request failed', ['error' => str_replace((string) config('services.jooble.key'), '***', $exception->getMessage())]);

            return null;
        }
    }
}
