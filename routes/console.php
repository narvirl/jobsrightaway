<?php

use Illuminate\Support\Facades\Schedule;

/*
| Daily job refresh. On the server add ONE cron entry and Laravel handles the rest:
|   * * * * * cd /path/to/jobsrightaway && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('jobs:scrape')
    ->dailyAt(config('jobscraper.daily_at'))
    ->withoutOverlapping(180)
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/scraper.log'));

// Job alert emails go out after the morning scrape has landed.
Schedule::command('alerts:send daily')
    ->dailyAt(config('jobscraper.alerts_at'))
    ->withoutOverlapping(120)
    ->appendOutputTo(storage_path('logs/alerts.log'));

// LinkedIn — 6 posts/day
foreach ([1 => '09:00', 2 => '10:00', 3 => '13:00', 4 => '16:00', 5 => '19:00', 6 => '21:00'] as $slot => $time) {
    Schedule::command("linkedin:post --slot={$slot}")
        ->timezone('Asia/Kolkata')
        ->dailyAt($time)
        ->withoutOverlapping(30)
        ->appendOutputTo(storage_path('logs/linkedin.log'));
}

Schedule::command('alerts:send weekly')
    ->weeklyOn(1, config('jobscraper.alerts_at'))
    ->withoutOverlapping(120)
    ->appendOutputTo(storage_path('logs/alerts.log'));

// Ping IndexNow (Bing, Yandex and others) with jobs that changed in the morning scrape.
Schedule::command('seo:indexnow')
    ->dailyAt('06:00')
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/indexnow.log'));
