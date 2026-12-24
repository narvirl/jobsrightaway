<?php

use Illuminate\Support\Facades\Schedule;

/*
| Daily job refresh. On the server add ONE cron entry and Laravel handles the rest:
|   * * * * * cd /path/to/jobsrightaway && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('jobs:scrape')
    ->dailyAt(config('jobscraper.daily_at'))
    ->timezone(config('jobscraper.timezone'))
    ->withoutOverlapping(180)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scraper.log'));

// A scrape an admin asked for on the scraper health page. The page also starts it straight away when the
// server allows background processes; this catches it otherwise, at the next cron run.
Schedule::command('jobs:scrape --queued')
    ->everyMinute()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scraper.log'));

// Take expired jobs off the site even on days the scrape fails. Listings already hide them by age; this
// switches them off for good so admin counts, saved jobs and job pages (410) agree. The server cron is hourly.
Schedule::command('jobs:expire')
    ->hourly()
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/expire.log'));

// Keep the saved job counts fresh, so no visitor waits while they are counted.
Schedule::command('jobs:warm-counts')->hourly()->withoutOverlapping(30);

// "Confirm your email" messages that didn't fit in the daily limit when they were asked for.
Schedule::command('alerts:confirm')->hourly()->withoutOverlapping(30)->appendOutputTo(storage_path('logs/alerts.log'));

// Job alert emails go out after the morning scrape has landed, a small batch every hour so we stay inside the
// mail server's sending limits. Weekly alerts that don't fit on Monday continue on Tuesday.
Schedule::command('alerts:send weekly --limit='.config('jobscraper.alerts_per_batch'))
    ->hourly()
    ->days([1, 2])
    ->between(config('jobscraper.alerts_at'), '23:59')
    ->withoutOverlapping(50)
    ->appendOutputTo(storage_path('logs/alerts.log'));

Schedule::command('alerts:send daily --limit='.config('jobscraper.alerts_per_batch'))
    ->hourly()
    ->between(config('jobscraper.alerts_at'), '23:59')
    ->withoutOverlapping(50)
    ->appendOutputTo(storage_path('logs/alerts.log'));

// Ping IndexNow (Bing, Yandex and others) with jobs that changed in the morning scrape.
Schedule::command('seo:indexnow')
    ->dailyAt('06:00')
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/indexnow.log'));
