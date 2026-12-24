<?php

namespace App\Http\Controllers;

use App\Enums\ReviewStatus;
use App\Models\JobProfile;
use App\Services\AlertConfirmations;
use App\Services\AlertMatcher;
use App\Services\JobFacets;
use App\Services\ProfileFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function dashboard(Request $request, AlertMatcher $matcher): View
    {
        $user = $request->user();
        $profile = $user->profile;

        return view('account.dashboard', [
            'user' => $user,
            'profile' => $profile,
            'savedJobs' => $user->savedJobs()->live()->with('skills')->latest('saved_jobs.created_at')->limit(3)->get(),
            'savedCount' => $user->savedJobs()->count(),
            'recentClicks' => $user->jobClicks()->with('jobListing')->latest('created_at')->limit(5)->get(),
            'applyCount' => $user->jobClicks()->count(),
            'recommended' => $profile ? $matcher->matchesFor($profile, now()->subDays(14), 5) : collect(),
        ]);
    }

    public function editProfile(Request $request, JobFacets $facets): View
    {
        $profile = $request->user()->profile ?? new JobProfile([
            'full_name' => $request->user()->name,
            'email' => $request->user()->email,
            'alert_frequency' => 'weekly',
        ]);

        return view('account.profile', [
            'profile' => $profile,
            'suggestedSkills' => collect($facets->topSkills(20))->pluck('name')->merge($profile->skills ?? [])->unique()->values()->all(),
        ]);
    }

    public function updateProfile(Request $request, ProfileFields $fields, AlertConfirmations $confirmations): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => $user->email]);

        $data = $fields->normalize($request->validate([...$fields->rules(1), ...$fields->rules(2), ...$fields->rules(3)]));

        $profile = $user->profile ?? new JobProfile(['uuid' => (string) Str::uuid(), 'user_id' => $user->id]);
        $profile->fill([...$data, 'unsubscribed_at' => $data['alerts_consent'] ? null : $profile->unsubscribed_at])->save();

        $user->update(['name' => $data['full_name']]);

        if ($user->email_verified_at && $profile->needsEmailConfirmation()) {
            $confirmations->confirm($profile);
        }

        $confirmations->send($profile);

        return redirect()->route('account.profile')->with('status', $profile->needsEmailConfirmation()
            ? 'Profile saved. Open the link we email you to start your job alerts.'
            : 'Profile saved. You can now apply in one click.');
    }

    public function saved(Request $request): View
    {
        return view('account.saved', [
            'jobs' => $request->user()->savedJobs()->with('skills')->latest('saved_jobs.created_at')->paginate(20),
        ]);
    }

    public function settings(): View
    {
        return view('account.settings');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // The new password ends every other session (AuthenticateSession compares it on each request).
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();

        return back()->with('status', 'Password updated. Other devices are signed out.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('deleteAccount', ['password' => ['required', 'current_password']]);

        $user = $request->user();
        Auth::logout();

        DB::transaction(function () use ($user) {
            $user->jobPosts()->update(['review_status' => ReviewStatus::Closed, 'is_active' => false]);

            // Alert sign-ups made as a guest, if this account has shown that the address is its own.
            if ($user->email_verified_at) {
                JobProfile::where('email', $user->email)->whereNull('user_id')->delete();
            }

            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
