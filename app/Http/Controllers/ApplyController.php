<?php

namespace App\Http\Controllers;

use App\Models\JobClick;
use App\Models\JobListing;
use App\Models\JobProfile;
use App\Services\VisitorCounter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplyController extends Controller
{
    /**
     * Signed-in users with a complete profile confirm their details on one page;
     * everyone else goes through the three-step profile.
     */
    public function review(Request $request, JobListing $job): View|RedirectResponse
    {
        abort_unless($job->isLive(), 410, 'This job is no longer available.');

        $profile = $request->user()?->profile;

        if (! $profile?->isComplete()) {
            return redirect()->route('profile.step', ['step' => 1, 'job' => $job->slug]);
        }

        $profile->update(['job_listing_id' => $job->id]);

        return view('apply.review', [
            'job' => $job->load('skills'),
            'profile' => $profile,
            'saved' => $request->user()->savedJobs()->whereKey($job->id)->exists(),
        ]);
    }

    /**
     * Record the click-through (bots skipped, the public total counted once per session), then send the visitor to the employer's application page.
     */
    public function go(Request $request, JobListing $job, VisitorCounter $counter): RedirectResponse
    {
        // Never forward to a link nobody has reviewed yet, or to one of a closed job.
        abort_unless($job->isLive(), 410, 'This job is no longer available.');

        if ($counter->isBot($request)) {
            return redirect()->away($job->apply_url);
        }

        $counter->countApplyClick($request, $job);

        $profileUuid = $request->session()->get('completed_profile');

        JobClick::create([
            'job_listing_id' => $job->id,
            'user_id' => $request->user()?->id,
            'job_profile_id' => $request->user()?->profile?->id
                ?? ($profileUuid ? JobProfile::where('uuid', $profileUuid)->value('id') : null),
        ]);

        return redirect()->away($job->apply_url);
    }
}
