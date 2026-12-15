<?php

namespace App\Http\Controllers;

use App\Exceptions\GoogleAnalyticsException;
use App\Filament\Pages\Analytics;
use App\Services\GoogleAnalytics;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * "Connect Google Analytics" on the admin Analytics page: sends the admin to Google's sign-in page and saves
 * the refresh token Google hands back, so reports are read with the admin's own Google account.
 */
class GoogleAnalyticsConnectionController extends Controller
{
    private const STATE_KEY = 'google-analytics.oauth-state';

    public function __construct(private GoogleAnalytics $analytics) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->analytics->hasOAuthClient()) {
            return $this->backToAnalytics('Set GA_OAUTH_CLIENT_ID and GA_OAUTH_CLIENT_SECRET in .env first.', success: false);
        }

        $state = Str::random(40);
        $request->session()->put(self::STATE_KEY, $state);

        return redirect()->away($this->analytics->authorizationUrl(self::callbackUrl(), $state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull(self::STATE_KEY);

        if (! is_string($expectedState) || ! hash_equals($expectedState, (string) $request->query('state'))) {
            return $this->backToAnalytics('The Google sign-in expired or did not start here. Click "Connect Google Analytics" again.', success: false);
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->backToAnalytics('Google sign-in was cancelled: '.$request->query('error', 'no code returned'), success: false);
        }

        try {
            $connection = $this->analytics->connect((string) $request->query('code'), self::callbackUrl(), $request->user());
        } catch (GoogleAnalyticsException $exception) {
            report($exception);

            return $this->backToAnalytics($exception->getMessage(), success: false);
        }

        return $this->backToAnalytics('Google Analytics connected'.($connection->google_email ? ' as '.$connection->google_email : '').'.', success: true);
    }

    /**
     * The redirect URI registered on the OAuth client in Google Cloud.
     */
    public static function callbackUrl(): string
    {
        return route('filament.admin.google-analytics.callback');
    }

    private function backToAnalytics(string $message, bool $success): RedirectResponse
    {
        $notification = Notification::make()->title($message);
        ($success ? $notification->success() : $notification->danger()->persistent())->send();

        return redirect()->to(Analytics::getUrl());
    }
}
