<?php

namespace App\Services;

use App\Exceptions\GoogleAnalyticsException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Google Analytics 4: the measurement id the site's tag uses, and reports read back through the GA4 Data API
 * for the admin analytics page.
 *
 * Reports authenticate as a service account (a JSON key file kept outside the repository) and are cached,
 * so the admin page makes at most a handful of API calls an hour. No Google SDK is needed: the service
 * account's token is a JWT signed with openssl and swapped for an access token over HTTPS.
 */
class GoogleAnalytics
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const REPORT_URL = 'https://analyticsdata.googleapis.com/v1beta/properties/%s:runReport';

    private const QUEUED_EVENTS_KEY = 'analytics.events';

    private const SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    /**
     * The GA4 measurement id (G-XXXXXXX) for the site's tag, or null when Google Analytics is off.
     */
    public function measurementId(): ?string
    {
        $id = trim((string) config('services.google_analytics.measurement_id'));

        return preg_match('/^G-[A-Z0-9]+$/i', $id) === 1 ? strtoupper($id) : null;
    }

    /**
     * The Google Tag Manager container id (GTM-XXXXXXX), or null. When set, GTM loads instead of the gtag
     * snippet and the site's events go to its dataLayer, so GA4 is configured inside GTM and nothing counts twice.
     */
    public function tagManagerId(): ?string
    {
        $id = trim((string) config('services.google_analytics.tag_manager_id'));

        return preg_match('/^GTM-[A-Z0-9]+$/i', $id) === 1 ? strtoupper($id) : null;
    }

    /**
     * Whether the site loads a Google tag at all, through Tag Manager or directly.
     */
    public function isTracking(): bool
    {
        return $this->tagManagerId() !== null || $this->measurementId() !== null;
    }

    /**
     * Remember an event (such as sign_up) to send from the next page that loads the tag, for actions that end in a redirect.
     *
     * @param  array<string, scalar>  $params
     */
    public function queueEvent(string $name, array $params = []): void
    {
        if (! $this->isTracking() || ! request()->hasSession()) {
            return;
        }

        request()->session()->push(self::QUEUED_EVENTS_KEY, [$name, $params]);
    }

    /**
     * Take the queued events out of the session, to be sent by the tag on this page.
     *
     * @return list<array{0: string, 1: array<string, scalar>}>
     */
    public static function pullQueuedEvents(): array
    {
        return request()->hasSession() ? array_values((array) request()->session()->pull(self::QUEUED_EVENTS_KEY, [])) : [];
    }

    /**
     * Whether the admin can read reports: a property id and a readable service-account key are set.
     */
    public function canReport(): bool
    {
        $path = (string) config('services.google_analytics.credentials');

        return $this->propertyId() !== null && $path !== '' && is_readable($path);
    }

    /**
     * Totals over the last $days days, today included.
     *
     * @return array{users: int, new_users: int, sessions: int, page_views: int, engagement_seconds: float, engaged_sessions: int}
     */
    public function overview(int $days): array
    {
        $row = $this->report([
            'dateRanges' => [$this->range($days)],
            'metrics' => self::metrics(['activeUsers', 'newUsers', 'sessions', 'screenPageViews', 'userEngagementDuration', 'engagedSessions']),
        ])[0] ?? [];

        return [
            'users' => (int) ($row['activeUsers'] ?? 0),
            'new_users' => (int) ($row['newUsers'] ?? 0),
            'sessions' => (int) ($row['sessions'] ?? 0),
            'page_views' => (int) ($row['screenPageViews'] ?? 0),
            'engagement_seconds' => (float) ($row['userEngagementDuration'] ?? 0),
            'engaged_sessions' => (int) ($row['engagedSessions'] ?? 0),
        ];
    }

    /**
     * Users and page views for each of the last $days days, oldest first, with missing days as zero.
     *
     * @return array<string, array{users: int, page_views: int}> date (Y-m-d) => totals
     */
    public function daily(int $days): array
    {
        $rows = collect($this->report([
            'dateRanges' => [$this->range($days)],
            'dimensions' => [['name' => 'date']],
            'metrics' => self::metrics(['activeUsers', 'screenPageViews']),
            'orderBys' => [['dimension' => ['dimensionName' => 'date']]],
        ]))->keyBy(fn (array $row): string => substr($row['date'], 0, 4).'-'.substr($row['date'], 4, 2).'-'.substr($row['date'], 6, 2));

        $series = [];

        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $day = now()->subDays($offset)->toDateString();
            $series[$day] = [
                'users' => (int) ($rows[$day]['activeUsers'] ?? 0),
                'page_views' => (int) ($rows[$day]['screenPageViews'] ?? 0),
            ];
        }

        return $series;
    }

    /**
     * Where visitors came from (source / medium) over the last $days days, by sessions.
     *
     * @return list<array{source: string, sessions: int, users: int, engaged_sessions: int}>
     */
    public function topSources(int $days, int $limit = 10): array
    {
        return array_map(fn (array $row): array => [
            'source' => $row['sessionSourceMedium'],
            'sessions' => (int) $row['sessions'],
            'users' => (int) $row['activeUsers'],
            'engaged_sessions' => (int) $row['engagedSessions'],
        ], $this->report([
            'dateRanges' => [$this->range($days)],
            'dimensions' => [['name' => 'sessionSourceMedium']],
            'metrics' => self::metrics(['sessions', 'activeUsers', 'engagedSessions']),
            'orderBys' => [['metric' => ['metricName' => 'sessions'], 'desc' => true]],
            'limit' => $limit,
        ]));
    }

    /**
     * Visitors by country over the last $days days.
     *
     * @return list<array{country: string, users: int, page_views: int}>
     */
    public function topCountries(int $days, int $limit = 10): array
    {
        return array_map(fn (array $row): array => [
            'country' => $row['country'],
            'users' => (int) $row['activeUsers'],
            'page_views' => (int) $row['screenPageViews'],
        ], $this->report([
            'dateRanges' => [$this->range($days)],
            'dimensions' => [['name' => 'country']],
            'metrics' => self::metrics(['activeUsers', 'screenPageViews']),
            'orderBys' => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]],
            'limit' => $limit,
        ]));
    }

    /**
     * The most viewed job pages over the last $days days, with the average time a view kept the page in front of the visitor.
     *
     * @return list<array{path: string, title: string, views: int, users: int, seconds_per_view: float}>
     */
    public function jobPages(int $days, int $limit = 25): array
    {
        return array_map(fn (array $row): array => [
            'path' => $row['pagePath'],
            'title' => $row['pageTitle'],
            'views' => (int) $row['screenPageViews'],
            'users' => (int) $row['activeUsers'],
            'seconds_per_view' => (int) $row['screenPageViews'] > 0 ? (float) $row['userEngagementDuration'] / (int) $row['screenPageViews'] : 0.0,
        ], $this->report([
            'dateRanges' => [$this->range($days)],
            'dimensions' => [['name' => 'pagePath'], ['name' => 'pageTitle']],
            'metrics' => self::metrics(['screenPageViews', 'activeUsers', 'userEngagementDuration']),
            'dimensionFilter' => ['filter' => [
                'fieldName' => 'pagePath',
                'stringFilter' => ['matchType' => 'FULL_REGEXP', 'value' => '^/jobs/[^/]+/?$'],
            ]],
            'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]],
            'limit' => $limit,
        ]));
    }

    /**
     * Run a GA4 Data API report and return its rows keyed by dimension and metric name, cached.
     *
     * @param  array<string, mixed>  $request  a runReport request body
     * @return list<array<string, string>>
     *
     * @throws GoogleAnalyticsException
     */
    public function report(array $request): array
    {
        if (! $this->canReport()) {
            throw new GoogleAnalyticsException('Google Analytics reporting is not set up: add GA_PROPERTY_ID and GA_CREDENTIALS_PATH to .env.');
        }

        $cacheKey = 'google-analytics.report.'.md5($this->propertyId().json_encode($request));

        return Cache::remember($cacheKey, now()->addMinutes((int) config('services.google_analytics.cache_minutes', 60)), function () use ($request): array {
            $response = $this->send(fn () => Http::withToken($this->accessToken())
                ->acceptJson()
                ->timeout(15)
                ->post(sprintf(self::REPORT_URL, $this->propertyId()), $request));

            if ($response->failed()) {
                throw new GoogleAnalyticsException('Google Analytics answered '.$response->status().': '.($response->json('error.message') ?? 'no details'));
            }

            $dimensions = array_column($response->json('dimensionHeaders') ?? [], 'name');
            $metrics = array_column($response->json('metricHeaders') ?? [], 'name');

            return array_map(fn (array $row): array => [
                ...array_combine($dimensions, array_column($row['dimensionValues'] ?? [], 'value')),
                ...array_combine($metrics, array_column($row['metricValues'] ?? [], 'value')),
            ], $response->json('rows') ?? []);
        });
    }

    /**
     * The numeric GA4 property id reports are read from (GA_PROPERTY_ID), or null when it isn't set.
     */
    public function propertyId(): ?string
    {
        $id = preg_replace('/^properties\//', '', trim((string) config('services.google_analytics.property_id')));

        return ctype_digit($id) ? $id : null;
    }

    /**
     * An OAuth access token for the service account, reused until shortly before it expires.
     *
     * @throws GoogleAnalyticsException
     */
    private function accessToken(): string
    {
        $key = $this->serviceAccountKey();
        $cacheKey = 'google-analytics.token.'.md5($key['client_email']);

        if ($token = Cache::get($cacheKey)) {
            return $token;
        }

        $response = $this->send(fn () => Http::asForm()->acceptJson()->timeout(15)->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $this->signedAssertion($key),
        ]));

        $token = $response->json('access_token');

        if ($response->failed() || ! is_string($token)) {
            throw new GoogleAnalyticsException('Google refused the service account key: '.($response->json('error_description') ?? $response->json('error') ?? $response->status()));
        }

        Cache::put($cacheKey, $token, now()->addSeconds(max(60, (int) $response->json('expires_in', 3600) - 300)));

        return $token;
    }

    /**
     * The service account's email and private key from its JSON key file.
     *
     * @return array{client_email: string, private_key: string, token_uri?: string}
     *
     * @throws GoogleAnalyticsException
     */
    private function serviceAccountKey(): array
    {
        $key = json_decode((string) file_get_contents((string) config('services.google_analytics.credentials')), true);

        if (! is_array($key) || empty($key['client_email']) || empty($key['private_key'])) {
            throw new GoogleAnalyticsException('The file at GA_CREDENTIALS_PATH is not a service account JSON key.');
        }

        return $key;
    }

    /**
     * A JWT, signed with the service account's private key, asking for read-only Analytics access.
     *
     * @param  array{client_email: string, private_key: string}  $key
     *
     * @throws GoogleAnalyticsException
     */
    private function signedAssertion(array $key): string
    {
        $now = time();
        $segments = [
            self::base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
            self::base64Url(json_encode([
                'iss' => $key['client_email'],
                'scope' => self::SCOPE,
                'aud' => self::TOKEN_URL,
                'iat' => $now,
                'exp' => $now + 3600,
            ])),
        ];

        $privateKey = openssl_pkey_get_private($key['private_key']);

        if ($privateKey === false || ! openssl_sign(implode('.', $segments), $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new GoogleAnalyticsException('The service account private key could not be read.');
        }

        return implode('.', [...$segments, self::base64Url($signature)]);
    }

    /**
     * @param  callable(): Response  $request
     *
     * @throws GoogleAnalyticsException
     */
    private function send(callable $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException $exception) {
            throw new GoogleAnalyticsException('Could not reach Google Analytics: '.$exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @return array{startDate: string, endDate: string}
     */
    private function range(int $days): array
    {
        return ['startDate' => ($days - 1).'daysAgo', 'endDate' => 'today'];
    }

    /**
     * @param  list<string>  $names
     * @return list<array{name: string}>
     */
    private static function metrics(array $names): array
    {
        return array_map(fn (string $name): array => ['name' => $name], $names);
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
