<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Job scraper
    |--------------------------------------------------------------------------
    |
    | `php artisan jobs:scrape` runs jobscraper.py with these options and then
    | imports the JSON it writes. The scheduler runs it daily (routes/console.php).
    |
    */

    'python' => env('JOBSCRAPER_PYTHON', PHP_OS_FAMILY === 'Windows' ? 'py -3' : (function () {
        // Hostinger CloudLinux has Python 3.7+ under /opt/alt; prefer the newest available.
        foreach (['/opt/alt/python311/usr/bin/python3', '/opt/alt/python310/usr/bin/python3',
            '/opt/alt/python39/usr/bin/python3', '/opt/alt/python38/usr/bin/python3',
            '/opt/alt/python37/usr/bin/python3'] as $p) {
            if (is_executable($p)) {
                return $p;
            }
        }

        return 'python3';
    })()),

    'script' => base_path('jobscraper.py'),

    // PHP command line binary used to start a scrape from the admin panel in the background.
    // The web server's own PHP binary is not a CLI one, so look for Hostinger's PHP 8.3 first.
    'php' => env('JOBSCRAPER_PHP', is_executable('/opt/alt/php83/usr/bin/php') ? '/opt/alt/php83/usr/bin/php' : 'php'),

    'output_dir' => storage_path('app/private/scrapes'),

    // Fast, browser-free sources. Add naukri, foundit, indeed ... only if Playwright is installed on the server.
    // Naukri, NaukriGulf, Indeed, SimplyHired, Wellfound and LinkedIn are left out on purpose: their terms forbid
    // automated access and they block bots. Adzuna, Jooble and Michael Page bring in jobs from other countries.
    'sites' => env('JOBSCRAPER_SITES', 'ats,remoteok,weworkremotely,arbeitnow,himalayas,remotive,jobicy,hnhiring,adzuna,jooble,builtin,shine,michaelpage,workingnomads'),

    // Adzuna API countries, comma separated (in,gb,us,sg,au,ca,de,nl,...). The first gets every page, the rest page 1.
    'adzuna_countries' => env('JOBSCRAPER_ADZUNA_COUNTRIES', 'in'),

    // Most Adzuna API calls per scrape, to stay inside the API plan's limits.
    'adzuna_max_calls' => (int) env('JOBSCRAPER_ADZUNA_MAX_CALLS', 100),

    // Most Jooble API calls per scrape. The key's 100 calls a day are shared with the sponsored jobs
    // (services.jooble.daily_limit), so keep the two together at or under 100.
    // One call per query and location (100 jobs each): 27 queries (with the QA and testing ones) x India and the UAE.
    // Each JOOBLE_COUNTRY_KEYS key has its own budget (--jooble-country-max-calls, 90), one call per query.
    'jooble_max_calls' => (int) env('JOBSCRAPER_JOOBLE_MAX_CALLS', 40),

    // Jooble locations searched for every query (when no location is set), comma separated.
    'jooble_locations' => env('JOBSCRAPER_JOOBLE_LOCATIONS', 'India,United Arab Emirates'),

    // Michael Page English-language country sites by domain ending: co.in (India), ae (UAE), co.uk, com (USA), ca ...
    // co.nz answers our requests with HTTP 403, so it is left out.
    'michaelpage_sites' => env('JOBSCRAPER_MICHAELPAGE_SITES', 'co.in,ae,co.uk,com.sg,com.au,com,ca,com.hk,com.my,ie'),

    // Searched first on every run, then the broad IT sweep. Comma separated.
    'priority_queries' => env('JOBSCRAPER_PRIORITY_QUERIES', 'flutter developer,mobile developer,android developer,ios developer,react native developer,ai engineer,machine learning engineer,generative ai,engineering manager,product manager,project manager,technical lead'),

    // Set to search only these queries (no broad sweep), e.g. "flutter developer,data analyst".
    'queries' => env('JOBSCRAPER_QUERIES', ''),

    'location' => env('JOBSCRAPER_LOCATION', ''),

    // Free API keys for the adzuna and jooble sources (India-friendly). Passed to the scraper
    // explicitly so they still work after `php artisan config:cache`.
    'api_keys' => [
        'ADZUNA_APP_ID' => env('ADZUNA_APP_ID'),
        'ADZUNA_APP_KEY' => env('ADZUNA_APP_KEY'),
        'JOOBLE_API_KEY' => env('JOOBLE_API_KEY'),
        // Extra free Jooble keys, one per country site: "in=KEY,ae=KEY,uk=KEY" (each has its own 100 calls a day).
        // A jooble.org key only sees jooble.org's own listings (about 20 per search in India); an in.jooble.org
        // key searches Jooble India's full index.
        'JOOBLE_COUNTRY_KEYS' => env('JOOBLE_COUNTRY_KEYS'),
        'JSEARCH_API_KEY' => env('JSEARCH_API_KEY'),
    ],

    'pages' => (int) env('JOBSCRAPER_PAGES', 2),

    // More countries make the run longer; the daily scrape starts at daily_at below.
    'timeout_seconds' => (int) env('JOBSCRAPER_TIMEOUT', 7200),

    // The daily scrape starts at daily_at in this timezone: 01:30 India time (20:00 UTC the day before).
    // The server cron runs `schedule:run` hourly, so keep this on a whole UTC hour (:30 in India time).
    'daily_at' => env('JOBSCRAPER_DAILY_AT', '01:30'),

    'timezone' => env('JOBSCRAPER_TIMEZONE', 'Asia/Kolkata'),

    // When daily alerts (and Monday's weekly alerts) start going out, in UTC. Keep it after the daily scrape.
    // From then until midnight UTC a small batch is sent every hour.
    'alerts_at' => env('JOB_ALERTS_AT', '08:00'),

    // Emails per hourly batch, and the most alerts in any 24 hours. Hostinger's free mail plan allows 100 emails
    // a day; the rest is left for password resets.
    'alerts_per_batch' => (int) env('JOB_ALERTS_PER_BATCH', 8),
    'alerts_daily_max' => (int) env('JOB_ALERTS_DAILY_MAX', 90),

    // The most "confirm your email" messages in any 24 hours. They count towards the daily maximum above.
    'confirmations_daily_max' => (int) env('ALERT_CONFIRMATIONS_DAILY_MAX', 40),

    // Hide listings not seen in a scrape for this many days, or posted longer ago than max_age_days.
    'expire_after_days' => (int) env('JOBSCRAPER_EXPIRE_AFTER_DAYS', 10),

    // Jobs expire this many days after their original posting date (the import date when the source gave none).
    'max_age_days' => (int) env('JOBSCRAPER_MAX_AGE_DAYS', 30),

    // Keep this many scrape output files.
    'keep_files' => 14,

];
