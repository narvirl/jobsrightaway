<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SavedJobController extends Controller
{
    /**
     * Save or un-save a job. Answers JSON for the heart button, a redirect otherwise.
     */
    public function toggle(Request $request, JobListing $job): JsonResponse|RedirectResponse
    {
        $result = $request->user()->savedJobs()->toggle($job->id);
        $saved = ! empty($result['attached']);

        if ($request->expectsJson()) {
            return response()->json(['saved' => $saved, 'count' => $request->user()->savedJobs()->count()]);
        }

        return back()->with('status', $saved ? 'Job saved.' : 'Job removed from saved.');
    }
}
