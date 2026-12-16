<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Partner job listings from Careerjet's search API (paid per click).
 * Careerjet's API is for live searches by a visitor, so each call names the visitor's IP address and browser.
 * That is also why these jobs are shown live and not imported by the nightly scraper.
 */
class CareerjetJobs
{
    /**
     * Careerjet locales chosen by words in the searched location; anything else uses the default locale.
     *
     * @var array<string, list<string>>
     */
    private const GULF_LOCALES = [
        'en_AE' => ['uae', 'emirates', 'dubai', 'abu dhabi', 'sharjah', 'ajman'],
        'en_SA' => ['saudi', 'riyadh', 'jeddah', 'dammam', 'ksa'],
        'en_QA' => ['qatar', 'doha'],
        'en_KW' => ['kuwait'],
        'en_OM' => ['oman', 'muscat'],
    ];

    public function isEnabled(): bool
    {
        return filled(config('services.careerjet.key'));
    }

    /**
     * @return list<array{title: string, company: string, location: string, salary: string, snippet: string, link: string}>
     */
    public function search(?string $keywords, ?string $location, string $visitorIp, string $visitorAgent, int $limit = 3): array
    {
        if (! $this->isEnabled() || blank($visitorIp) || blank($visitorAgent)) {
            return [];
        }

        $keywords = Str::of($keywords ?: config('services.careerjet.keywords'))->lower()->squish()->limit(60, '')->toString();
        $location = Str::of($location ?: config('services.careerjet.location'))->lower()->squish()->limit(60, '')->toString();
        $locale = $this->localeFor($location);
        $cacheKey = 'careerjet.'.md5("{$locale}|{$keywords}|{$location}");

        $jobs = Cache::get($cacheKey);

        if ($jobs === null) {
            $jobs = $this->fetch($keywords, $location, $locale, $visitorIp, $visitorAgent);

            // On failure, cache an empty result briefly so a Careerjet outage doesn't slow every page.
            Cache::put($cacheKey, $jobs ?? [], $jobs === null ? now()->addMinutes(10) : now()->addMinutes(config('services.careerjet.cache_minutes')));
        }

        return array_slice($jobs ?? [], 0, $limit);
    }

    public function localeFor(string $location): string
    {
        $location = Str::lower($location);

        foreach (self::GULF_LOCALES as $locale => $words) {
            if (Str::contains($location, $words)) {
                return $locale;
            }
        }

        return (string) config('services.careerjet.locale');
    }

    /**
     * @return list<array{title: string, company: string, location: string, salary: string, snippet: string, link: string}>|null
     */
    private function fetch(string $keywords, string $location, string $locale, string $visitorIp, string $visitorAgent): ?array
    {
        $countryWide = in_array($location, ['india', 'uae', 'united arab emirates', 'saudi arabia', 'qatar', 'kuwait', 'oman'], true);

        try {
            $response = Http::timeout(5)
                ->acceptJson()
                ->withBasicAuth((string) config('services.careerjet.key'), '')
                ->withHeaders(['Referer' => url()->current()])
                ->get('https://search.api.careerjet.net/v4/query', array_filter([
                    'locale_code' => $locale,
                    'keywords' => $keywords,
                    'location' => $countryWide ? null : $location,
                    'page_size' => 10,
                    'user_ip' => $visitorIp,
                    'user_agent' => $visitorAgent,
                ]));

            if (! $response->successful() || $response->json('type') !== 'JOBS') {
                Log::warning('Careerjet API request failed', ['status' => $response->status(), 'type' => $response->json('type')]);

                return $response->successful() ? [] : null;
            }

            return collect($response->json('jobs', []))
                ->filter(fn (mixed $job) => is_array($job) && filled($job['title'] ?? null) && Str::startsWith($job['url'] ?? '', 'https://'))
                ->map(fn (array $job) => [
                    'title' => Str::limit(strip_tags((string) $job['title']), 120),
                    'company' => strip_tags((string) ($job['company'] ?? '')),
                    'location' => strip_tags((string) ($job['locations'] ?? '')),
                    'salary' => strip_tags((string) ($job['salary'] ?? '')),
                    'snippet' => Str::limit(html_entity_decode(strip_tags((string) ($job['description'] ?? ''))), 160),
                    'link' => (string) $job['url'],
                ])
                ->values()
                ->all();
        } catch (Throwable $exception) {
            Log::warning('Careerjet API request failed', ['error' => $exception->getMessage()]);

            return null;
        }
    }
}
