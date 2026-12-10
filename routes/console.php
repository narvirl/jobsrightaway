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

// LinkedIn — 3 posts/day: morning spotlight, afternoon roundup, evening engagement
foreach ([1 => '09:00', 2 => '13:00', 3 => '18:30'] as $slot => $time) {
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
