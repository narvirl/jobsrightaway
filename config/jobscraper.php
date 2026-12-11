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

    'output_dir' => storage_path('app/private/scrapes'),

    // Fast, browser-free sources. Add naukri, foundit, indeed ... only if Playwright is installed on the server.
    'sites' => env('JOBSCRAPER_SITES', 'ats,remoteok,weworkremotely,arbeitnow,himalayas,themuse,remotive,jobicy,hnhiring,adzuna,jooble,builtin,instahyre,shine'),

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
        'JOOBLE_API_KEY'  => env('JOOBLE_API_KEY'),
        'JSEARCH_API_KEY' => env('JSEARCH_API_KEY'),
    ],

    'pages' => (int) env('JOBSCRAPER_PAGES', 2),

    'timeout_seconds' => (int) env('JOBSCRAPER_TIMEOUT', 3600),

    'daily_at' => env('JOBSCRAPER_DAILY_AT', '03:00'),

    // When daily alerts (and Monday's weekly alerts) are emailed. Keep it after daily_at.
    'alerts_at' => env('JOB_ALERTS_AT', '08:00'),

    // Hide listings not seen in a scrape for this many days, or posted longer ago than max_age_days.
    'expire_after_days' => (int) env('JOBSCRAPER_EXPIRE_AFTER_DAYS', 10),

    'max_age_days' => (int) env('JOBSCRAPER_MAX_AGE_DAYS', 60),

    // Keep this many scrape output files.
    'keep_files' => 14,

];
