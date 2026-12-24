<?php

namespace App\Http\Controllers;

use App\Models\JobProfile;
use App\Services\AlertConfirmations;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AlertController extends Controller
{
    /**
     * The link in the "confirm your email" message. Opening it changes nothing yet, because mail
     * scanners open links too; the button on the page starts the alerts.
     */
    public function askToStart(JobProfile $profile): View
    {
        return view('alerts.confirm', ['profile' => $profile, 'confirmed' => $profile->email_confirmed_at !== null && $profile->unsubscribed_at === null]);
    }

    public function start(JobProfile $profile, AlertConfirmations $confirmations): View
    {
        $confirmations->confirm($profile);

        return view('alerts.confirm', ['profile' => $profile, 'confirmed' => true]);
    }

    /**
     * Landing page for the unsubscribe link in an alert email.
     */
    public function confirm(JobProfile $profile): View
    {
        return view('alerts.unsubscribe', [
            'profile' => $profile,
            'unsubscribed' => $profile->unsubscribed_at !== null,
        ]);
    }

    /**
     * Unsubscribes every profile with this address. Mail providers also POST here
     * directly for one-click unsubscribe (RFC 8058), so it's CSRF-exempt and signed.
     */
    public function unsubscribe(Request $request, JobProfile $profile): View|Response
    {
        JobProfile::where('email', $profile->email)
            ->whereNull('unsubscribed_at')
            ->update(['unsubscribed_at' => now()]);

        if ($request->has('List-Unsubscribe')) {
            return response()->noContent();
        }

        return view('alerts.unsubscribe', ['profile' => $profile, 'unsubscribed' => true]);
    }
}
