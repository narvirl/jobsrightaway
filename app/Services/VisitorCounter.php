<?php

namespace App\Services;

use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Public counters: job views, apply clicks and site visitors.
 *
 * Built for shared hosting: each visitor costs at most one UPDATE per job viewed, per job applied to and per
 * site visit, bots are ignored, and the footer total is cached so pages don't query it on every request.
 */
class VisitorCounter
{
    public const VISITOR_COOKIE = 'jra_visitor';

    private const VISITOR_CACHE_KEY = 'site-counters.visitors';

    /** How many job ids a session remembers per counter, so the session payload stays small. */
    private const SESSION_MEMORY = 200;

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|mediapartners|adsbot|facebookexternalhit|embedly|preview|'
        .'headless|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|curl|wget|python|httpclient|okhttp|'
        .'java\/|go-http|axios|node-fetch|scrapy|feedfetcher|whatsapp|telegram|discord|semrush|ahrefs|petal|bytespider/i';

    public function isBot(Request $request): bool
    {
        $userAgent = (string) $request->userAgent();

        return $userAgent === '' || preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }

    /**
     * Count a view once per job per session; returns whether it was counted.
     */
    public function countJobView(Request $request, JobListing $job): bool
    {
        if (! $this->isFirstInSession($request, 'counted.views', $job)) {
            return false;
        }

        JobListing::whereKey($job->id)->toBase()->increment('views');
        $job->setRawAttributes([...$job->getAttributes(), 'views' => $job->views + 1], true);

        return true;
    }

    /**
     * Count an apply click once per job per session; returns whether it was counted.
     */
    public function countApplyClick(Request $request, JobListing $job): bool
    {
        if (! $this->isFirstInSession($request, 'counted.clicks', $job)) {
            return false;
        }

        JobListing::whereKey($job->id)->toBase()->increment('apply_clicks');

        return true;
    }

    /**
     * Add one to the site's visitor total.
     */
    public function countSiteVisitor(): void
    {
        $updated = DB::table('site_counters')->where('name', 'visitors')->increment('count');

        if ($updated === 0) {
            DB::table('site_counters')->insertOrIgnore(['name' => 'visitors', 'count' => 1]);
        }
    }

    /**
     * The visitor total shown in the footer, refreshed every ten minutes.
     */
    public function totalVisitors(): int
    {
        return (int) Cache::remember(self::VISITOR_CACHE_KEY, now()->addMinutes(10), fn (): int => $this->currentVisitors());
    }

    /**
     * The visitor total straight from the database, for the admin dashboard.
     */
    public function currentVisitors(): int
    {
        return (int) DB::table('site_counters')->where('name', 'visitors')->value('count');
    }

    private function isFirstInSession(Request $request, string $key, JobListing $job): bool
    {
        if ($this->isBot($request) || ! $request->hasSession()) {
            return false;
        }

        $session = $request->session();
        $counted = (array) $session->get($key, []);

        if (in_array($job->id, $counted, true)) {
            return false;
        }

        $session->put($key, array_slice([...$counted, $job->id], -self::SESSION_MEMORY));

        return true;
    }
}
