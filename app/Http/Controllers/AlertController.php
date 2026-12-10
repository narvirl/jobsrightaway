<?php

namespace App\Http\Controllers;

use App\Models\JobProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AlertController extends Controller
{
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
