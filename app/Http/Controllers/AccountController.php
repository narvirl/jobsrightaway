<?php

namespace App\Http\Controllers;

use App\Models\JobProfile;
use App\Services\AlertMatcher;
use App\Services\JobFacets;
use App\Services\ProfileFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'savedJobs' => $user->savedJobs()->active()->with('skills')->latest('saved_jobs.created_at')->limit(3)->get(),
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

    public function updateProfile(Request $request, ProfileFields $fields): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => $user->email]);

        $data = $fields->normalize($request->validate([...$fields->rules(1), ...$fields->rules(2), ...$fields->rules(3)]));

        $profile = $user->profile ?? new JobProfile(['uuid' => (string) Str::uuid(), 'user_id' => $user->id]);
        $profile->fill([...$data, 'unsubscribed_at' => $data['alerts_consent'] ? null : $profile->unsubscribed_at])->save();

        $user->update(['name' => $data['full_name']]);

        return redirect()->route('account.profile')->with('status', 'Profile saved. You can now apply in one click.');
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

        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('deleteAccount', ['password' => ['required', 'current_password']]);

        $user = $request->user();
        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
