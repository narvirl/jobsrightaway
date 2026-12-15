<?php

namespace App\Filament\Widgets\Concerns;

use App\Exceptions\GoogleAnalyticsException;
use App\Services\GoogleAnalytics;

/**
 * Runs a Google Analytics report for a widget, and keeps a short note for the widget to show when reports
 * are not set up yet or Google could not be reached, instead of breaking the page.
 */
trait ReadsGoogleAnalytics
{
    /** Days covered by the Google Analytics widgets, as in GA's own "Last 28 days". */
    protected const REPORT_DAYS = 28;

    protected ?string $analyticsProblem = null;

    /**
     * @template TResult
     *
     * @param  callable(GoogleAnalytics): TResult  $report
     * @param  TResult  $fallback
     * @return TResult
     */
    protected function fromGoogleAnalytics(callable $report, mixed $fallback): mixed
    {
        $analytics = app(GoogleAnalytics::class);

        if (! $analytics->canReport()) {
            $this->analyticsProblem = match (true) {
                $analytics->propertyId() === null => 'Google Analytics reports are not connected. Set GA_PROPERTY_ID in .env.',
                $analytics->hasOAuthClient() => 'Google Analytics reports are not connected. Click "Connect Google Analytics" at the top of this page.',
                default => 'Google Analytics reports are not connected. Set GA_OAUTH_CLIENT_ID and GA_OAUTH_CLIENT_SECRET in .env, then click "Connect Google Analytics" (or set GA_CREDENTIALS_PATH).',
            };

            return $fallback;
        }

        try {
            return $report($analytics);
        } catch (GoogleAnalyticsException $exception) {
            report($exception);
            $this->analyticsProblem = $exception->getMessage();

            return $fallback;
        }
    }
}
