<x-account-shell :title="'Hi, '.\Illuminate\Support\Str::before($user->name, ' ')" subtitle="Your job search at a glance">
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-5">
            <p class="text-xs font-bold tracking-wider text-ink-400 uppercase">Profile</p>
            <p class="mt-1 font-display text-3xl font-extrabold">{{ $profile?->completeness() ?? 0 }}%</p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-ink-100"><div class="h-full rounded-full bg-gradient-to-r from-brand-500 to-lime-accent" style="width: {{ $profile?->completeness() ?? 0 }}%"></div></div>
        </div>
        <a href="{{ route('account.saved') }}" class="card p-5 transition hover:shadow-lift">
            <p class="text-xs font-bold tracking-wider text-ink-400 uppercase">Saved jobs</p>
            <p class="mt-1 font-display text-3xl font-extrabold">{{ $savedCount }}</p>
            <p class="mt-2 text-xs font-semibold text-brand-600">View all →</p>
        </a>
        <div class="card p-5">
            <p class="text-xs font-bold tracking-wider text-ink-400 uppercase">Applications started</p>
            <p class="mt-1 font-display text-3xl font-extrabold">{{ $applyCount }}</p>
            <p class="mt-2 text-xs text-ink-400">Jobs you opened on the employer’s site</p>
        </div>
    </div>

    @if (! $profile?->isComplete())
        <div class="mt-6 flex flex-col items-start justify-between gap-4 rounded-card bg-lime-accent p-6 sm:flex-row sm:items-center">
            <div>
                <p class="font-display text-lg font-extrabold">Finish your profile to apply in one click</p>
                <p class="text-sm text-ink-700">We’ll fill in your details for every job from now on.</p>
            </div>
            <a href="{{ route('account.profile') }}" class="btn-dark shrink-0">Complete profile →</a>
        </div>
    @else
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-4 p-5">
            <div class="text-sm">
                <p class="font-semibold">{{ $profile->current_title }} · {{ $profile->city }}</p>
                <p class="text-ink-500">
                    Alerts: <strong class="text-ink-800">{{ $profile->alerts_consent && ! $profile->unsubscribed_at ? ucfirst($profile->alert_frequency) : 'Off' }}</strong>
                    @if ($profile->skills) · {{ collect($profile->skills)->take(4)->implode(', ') }} @endif
                </p>
            </div>
            <a href="{{ route('account.profile') }}" class="btn-ghost !py-2">Edit profile</a>
        </div>
    @endif

    <section class="mt-10">
        <div class="flex items-end justify-between">
            <h2 class="text-xl font-extrabold">Recommended for you</h2>
            <a href="{{ route('jobs.index', array_filter(['q' => $profile?->current_title])) }}" class="text-sm font-semibold text-brand-600">More jobs →</a>
        </div>
        <div class="mt-4 grid gap-4">
            @forelse ($recommended as $job)
                <x-job-card :job="$job" />
            @empty
                <p class="card p-6 text-sm text-ink-500">Add skills to your profile and we’ll recommend new jobs here.</p>
            @endforelse
        </div>
    </section>

    <div class="mt-8"><x-ad-slot placement="leaderboard" /></div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="card p-6">
            <h2 class="text-lg font-extrabold">Recently saved</h2>
            <ul class="mt-3 divide-y divide-ink-50">
                @forelse ($savedJobs as $job)
                    <li><a href="{{ route('jobs.show', $job) }}" class="flex items-center gap-3 py-3 hover:text-brand-700"><x-company-logo :job="$job" size="sm" /><span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ $job->title }}</span><span class="block truncate text-xs text-ink-400">{{ $job->company }}</span></span></a></li>
                @empty
                    <li class="py-3 text-sm text-ink-500">Tap the ♡ on any job to save it here.</li>
                @endforelse
            </ul>
        </section>
        <section class="card p-6">
            <h2 class="text-lg font-extrabold">Recent applications</h2>
            <ul class="mt-3 divide-y divide-ink-50">
                @forelse ($recentClicks as $click)
                    @continue(! $click->jobListing)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <a href="{{ route('jobs.show', $click->jobListing) }}" class="min-w-0 hover:text-brand-700"><span class="block truncate text-sm font-semibold">{{ $click->jobListing->title }}</span><span class="block truncate text-xs text-ink-400">{{ $click->jobListing->company }}</span></a>
                        <time class="shrink-0 text-xs text-ink-400">{{ $click->created_at->diffForHumans(short: true) }}</time>
                    </li>
                @empty
                    <li class="py-3 text-sm text-ink-500">Jobs you apply to will show up here.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-account-shell>
