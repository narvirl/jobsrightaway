<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\JobProfile;
use App\Models\User;
use App\Services\AlertConfirmations;
use App\Services\JobFacets;
use App\Services\ProfileFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Three-step job-seeker profile (job alerts). The listing's own application lives on the
 * employer's site; the final page hands the visitor over to it.
 */
class ProfileController extends Controller
{
    public const STEPS = [
        1 => ['title' => 'About you', 'subtitle' => 'So we know who the alerts are for'],
        2 => ['title' => 'Your experience', 'subtitle' => 'We match jobs to your skills'],
        3 => ['title' => 'Alerts & finish', 'subtitle' => 'Choose how often we email you'],
    ];

    private const DRAFT = 'profile_draft';

    private const CONFIRMATIONS_AN_HOUR = 5;

    public function __construct(private ProfileFields $fields, private AlertConfirmations $confirmations) {}

    public function show(Request $request, int $step, JobFacets $facets): View|RedirectResponse
    {
        if ($request->filled('job')) {
            $job = JobListing::live()->where('slug', $request->string('job'))->first();
            $request->session()->put(self::DRAFT.'.job_id', $job?->id);
        }

        $this->prefillFromAccount($request);

        if ($step > $this->firstIncompleteStep($request)) {
            return redirect()->route('profile.step', $this->firstIncompleteStep($request));
        }

        $job = $this->draftJob($request);

        return view('profile.step', [
            'step' => $step,
            'steps' => self::STEPS,
            'draft' => $request->session()->get(self::DRAFT, []),
            'job' => $job,
            'suggestedSkills' => $job?->skills->pluck('name')->all()
                ?: collect($facets->topSkills(12))->pluck('name')->all(),
        ]);
    }

    public function store(Request $request, int $step): RedirectResponse
    {
        if ($step > $this->firstIncompleteStep($request)) {
            return redirect()->route('profile.step', $this->firstIncompleteStep($request));
        }

        $user = $request->user();
        $rules = $this->fields->rules($step);

        if ($step === 1 && $user) {
            $request->merge(['email' => $user->email]);
        }

        if ($step === 3) {
            $rules['privacy'] = ['accepted'];
            if (! $user) {
                $rules['create_account'] = ['nullable', 'boolean'];
                $rules['password'] = ['exclude_unless:create_account,1', 'required', Password::defaults()];
            }
        }

        $data = $request->validate($rules);

        if ($step === 3 && ! $user && $request->boolean('create_account')
            && User::where('email', $request->session()->get(self::DRAFT.'.step1.email'))->exists()) {
            return back()->withInput()->withErrors([
                'create_account' => 'An account with this email already exists. Sign in to use it.',
            ]);
        }

        $request->session()->put(self::DRAFT.".step{$step}", $this->fields->normalize($data));

        if ($step < count(self::STEPS)) {
            return redirect()->route('profile.step', $step + 1);
        }

        $profile = $this->saveProfile($request, $user, $request->boolean('create_account') ? $data['password'] : null);

        $this->requestConfirmation($request, $profile);

        $request->session()->forget(self::DRAFT);
        $request->session()->put('completed_profile', $profile->uuid);

        return redirect()->route('profile.done', $profile);
    }

    public function done(Request $request, JobProfile $profile): View
    {
        abort_unless($request->session()->get('completed_profile') === $profile->uuid, 404);

        $job = $profile->jobListing;

        return view('profile.done', [
            'profile' => $profile,
            'job' => $job,
            'recommended' => JobListing::active()
                ->with('skills')
                ->when($job, fn ($query) => $query->whereKeyNot($job->id)->where('category', $job->category))
                ->when(! empty($profile->skills), fn ($query) => $query->whereHas(
                    'skills', fn ($skills) => $skills->whereIn('name', $profile->skills)
                ))
                ->latest('posted_at')
                ->limit(6)
                ->get(),
        ]);
    }

    /**
     * Create the profile (and optionally an account), or update a signed-in user's profile.
     */
    private function saveProfile(Request $request, ?User $user, ?string $password): JobProfile
    {
        $draft = $request->session()->get(self::DRAFT);
        $engagement = $request->session()->get('engagement', []);

        $attributes = [
            ...$draft['step1'],
            ...$draft['step2'],
            ...$draft['step3'],
            'job_listing_id' => $draft['job_id'] ?? null,
            'pages_viewed' => min((int) ($engagement['pages'] ?? 0), 65000),
            'seconds_on_site' => isset($engagement['started_at']) ? max(0, now()->timestamp - $engagement['started_at']) : 0,
        ];

        $profile = DB::transaction(function () use ($user, $password, $attributes) {
            if (! $user && $password) {
                $user = User::create(['name' => $attributes['full_name'], 'email' => $attributes['email'], 'password' => $password]);
            }

            $profile = $user?->profile ?? new JobProfile(['uuid' => (string) Str::uuid()]);
            $profile->fill([...$attributes, 'user_id' => $user?->id, 'unsubscribed_at' => null])->save();

            return $profile;
        });

        if (! $request->user() && $profile->user_id) {
            Auth::loginUsingId($profile->user_id, remember: true);
            $request->session()->regenerate();
        }

        return $profile;
    }

    /**
     * Start a signed-in user's draft from their saved profile so nothing is typed twice.
     */
    private function prefillFromAccount(Request $request): void
    {
        $profile = $request->user()?->profile;

        if (! $profile || $request->session()->has(self::DRAFT.'.step1')) {
            return;
        }

        $values = $profile->only(['full_name', 'email', 'phone', 'city', 'current_title', 'experience_years', 'skills', 'desired_job_type', 'work_mode_preference', 'linkedin_url', 'summary', 'alert_frequency', 'alerts_consent']);

        foreach ([1, 2, 3] as $section) {
            $request->session()->put(self::DRAFT.".prefill{$section}", array_intersect_key($values, $this->fields->rules($section)));
        }
    }

    /**
     * Ask for a confirmation of the address, unless this visitor already confirmed it for their account.
     * One connection can only trigger a few of these an hour.
     */
    private function requestConfirmation(Request $request, JobProfile $profile): void
    {
        if ($profile->user?->email_verified_at && $profile->user->email === $profile->email) {
            $this->confirmations->confirm($profile);

            return;
        }

        RateLimiter::attempt('alert-confirmation:'.$request->ip(), self::CONFIRMATIONS_AN_HOUR, fn () => $this->confirmations->send($profile), 3600);
    }

    private function firstIncompleteStep(Request $request): int
    {
        foreach (array_keys(self::STEPS) as $step) {
            if (! $request->session()->has(self::DRAFT.".step{$step}")) {
                return $step;
            }
        }

        return count(self::STEPS);
    }

    private function draftJob(Request $request): ?JobListing
    {
        $jobId = $request->session()->get(self::DRAFT.'.job_id');

        return $jobId ? JobListing::with('skills')->find($jobId) : null;
    }
}
