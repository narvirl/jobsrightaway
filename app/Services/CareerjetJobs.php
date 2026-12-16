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
     * Careerjet country sites chosen by words in the searched location; anything else uses the default locale.
     * Checked in order, so specific places come before words that other names contain.
     *
     * @var array<string, list<string>>
     */
    private const LOCALES = [
        'en_AE' => ['uae', 'emirates', 'dubai', 'abu dhabi', 'sharjah', 'ajman'],
        'en_SA' => ['saudi', 'riyadh', 'jeddah', 'dammam', 'ksa'],
        'en_QA' => ['qatar', 'doha'],
        'en_KW' => ['kuwait'],
        'en_OM' => ['oman', 'muscat'],
        'en_IN' => ['india', 'bengaluru', 'bangalore', 'mumbai', 'delhi', 'hyderabad', 'pune', 'chennai', 'kolkata', 'gurgaon', 'gurugram', 'noida'],
        'en_PK' => ['pakistan', 'karachi', 'lahore', 'islamabad'],
        'en_BD' => ['bangladesh', 'dhaka'],
        'en_SG' => ['singapore'],
        'en_MY' => ['malaysia', 'kuala lumpur'],
        'en_PH' => ['philippines', 'manila', 'cebu'],
        'en_HK' => ['hong kong'],
        'en_TW' => ['taiwan', 'taipei'],
        'en_VN' => ['vietnam', 'ho chi minh', 'hanoi'],
        'en_CN' => ['china', 'shanghai', 'beijing', 'shenzhen'],
        'ja_JP' => ['japan', 'tokyo', 'osaka'],
        'ko_KR' => ['korea', 'seoul'],
        'en_AU' => ['australia', 'sydney', 'melbourne', 'brisbane', 'perth'],
        'en_NZ' => ['new zealand', 'auckland', 'wellington'],
        'en_ZA' => ['south africa', 'johannesburg', 'cape town', 'pretoria', 'durban'],
        'fr_MA' => ['morocco', 'casablanca', 'rabat'],
        'en_IE' => ['ireland', 'dublin'],
        'en_GB' => ['united kingdom', 'england', 'scotland', 'wales', 'london', 'manchester', 'birmingham', 'edinburgh', 'uk'],
        'en_CA' => ['canada', 'toronto', 'vancouver', 'montreal', 'calgary', 'ottawa'],
        'en_US' => ['united states', 'usa', 'new york', 'san francisco', 'seattle', 'austin', 'boston', 'chicago', 'los angeles'],
        'es_MX' => ['mexico', 'méxico', 'guadalajara', 'monterrey'],
        'pt_BR' => ['brazil', 'brasil', 'são paulo', 'sao paulo', 'rio de janeiro'],
        'es_AR' => ['argentina', 'buenos aires'],
        'es_CL' => ['chile', 'santiago'],
        'es_CO' => ['colombia', 'bogota', 'bogotá', 'medellin'],
        'es_PE' => ['peru', 'perú', 'lima'],
        'de_DE' => ['germany', 'deutschland', 'berlin', 'munich', 'münchen', 'hamburg', 'frankfurt'],
        'de_AT' => ['austria', 'vienna', 'wien'],
        'de_CH' => ['switzerland', 'zurich', 'zürich', 'geneva', 'basel'],
        'fr_FR' => ['france', 'paris', 'lyon'],
        'nl_NL' => ['netherlands', 'amsterdam', 'rotterdam'],
        'nl_BE' => ['belgium', 'brussels', 'antwerp'],
        'es_ES' => ['spain', 'madrid', 'barcelona'],
        'pt_PT' => ['portugal', 'lisbon', 'porto'],
        'it_IT' => ['italy', 'milan', 'rome'],
        'pl_PL' => ['poland', 'warsaw', 'krakow', 'kraków'],
        'sv_SE' => ['sweden', 'stockholm'],
        'da_DK' => ['denmark', 'copenhagen'],
        'no_NO' => ['norway', 'oslo'],
        'fi_FI' => ['finland', 'helsinki'],
        'cs_CZ' => ['czech', 'prague'],
        'hu_HU' => ['hungary', 'budapest'],
        'tr_TR' => ['turkey', 'türkiye', 'istanbul', 'ankara'],
        'uk_UA' => ['ukraine', 'kyiv', 'kiev'],
    ];

    /**
     * Searches that name only a country (or a word like "remote") go country-wide on that country's site.
     *
     * @var list<string>
     */
    private const COUNTRY_WIDE = [
        'india', 'uae', 'united arab emirates', 'saudi arabia', 'qatar', 'kuwait', 'oman', 'remote', 'worldwide',
        'united kingdom', 'uk', 'usa', 'united states', 'canada', 'australia', 'germany', 'singapore',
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

        foreach (self::LOCALES as $locale => $words) {
            if (collect($words)->contains(fn (string $word): bool => preg_match('/\\b'.preg_quote($word, '/').'\\b/u', $location) === 1)) {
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
        $countryWide = in_array($location, self::COUNTRY_WIDE, true);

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
