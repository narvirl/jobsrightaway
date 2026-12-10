<x-layout :title="'Apply: '.$job->title" robots="noindex, nofollow">
    <section class="relative overflow-hidden bg-ink-950 pt-8 pb-28 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="absolute -top-40 right-0 size-[26rem] rounded-full bg-brand-600/40 blur-[120px]"></div>
        <div class="container-page relative">
            <x-journey :current="3" dark />
            <p class="eyebrow mt-8 !text-lime-accent">One-click apply</p>
            <h1 class="mt-2 text-4xl font-extrabold sm:text-5xl">Your profile is ready</h1>
            <p class="mt-2 text-white/60">Check your details, then continue to {{ $job->company }}’s application page.</p>
        </div>
    </section>

    <div class="container-page relative z-10 -mt-20 grid gap-8 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <div class="card overflow-hidden">
                <div class="flex items-center gap-4 border-b border-ink-100 p-6 sm:p-8">
                    <span class="grid size-14 place-items-center rounded-2xl bg-brand-600 font-display text-lg font-extrabold text-white">{{ auth()->user()->initials() }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-display text-xl font-extrabold">{{ $profile->full_name }}</p>
                        <p class="truncate text-sm text-ink-500">{{ $profile->current_title }} · {{ $profile->city }}</p>
                    </div>
                    <a href="{{ route('account.profile') }}" class="btn-ghost !py-2 !text-xs">Edit</a>
                </div>
                <dl class="grid gap-x-8 gap-y-4 p-6 text-sm sm:grid-cols-2 sm:p-8">
                    @foreach ([
                        'Email' => $profile->email,
                        'Phone' => $profile->phone ?: '—',
                        'Experience' => $profile->experience_years.' '.\Illuminate\Support\Str::plural('year', $profile->experience_years),
                        'Looking for' => \App\Enums\JobType::tryFrom((string) $profile->desired_job_type)?->label().' · '.\App\Enums\WorkMode::tryFrom((string) $profile->work_mode_preference)?->label(),
                        'LinkedIn / portfolio' => $profile->linkedin_url ?: '—',
                    ] as $label => $text)
                        <div>
                            <dt class="text-xs font-bold tracking-wider text-ink-400 uppercase">{{ $label }}</dt>
                            <dd class="mt-1 truncate font-medium text-ink-800">{{ $text }}</dd>
                        </div>
                    @endforeach
                    @if ($profile->skills)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-bold tracking-wider text-ink-400 uppercase">Skills</dt>
                            <dd class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($profile->skills as $skill)
                                    <span @class(['chip', 'chip-brand' => $job->skills->contains('name', $skill)])>{{ $skill }}</span>
                                @endforeach
                            </dd>
                        </div>
                    @endif
                </dl>
                <div class="flex flex-col gap-4 border-t border-ink-100 bg-ink-50/60 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <p class="text-xs text-ink-500">Your details aren’t sent to {{ $job->company }}. You’ll finish your application on their site.</p>
                    <a href="{{ route('jobs.go', $job) }}" target="_blank" rel="noopener nofollow" class="btn-primary shrink-0 px-8 py-3.5 text-base">Continue to {{ \Illuminate\Support\Str::limit($job->company, 24) }} ↗</a>
                </div>
            </div>

            <div class="mt-10"><x-ad-slot placement="in-article" /></div>
        </div>

        <aside class="space-y-6 lg:col-span-4">
            <div class="card p-5">
                <p class="text-xs font-bold tracking-wider text-ink-400 uppercase">You’re applying to</p>
                <div class="mt-3 flex items-center gap-4">
                    <x-company-logo :job="$job" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-display font-bold">{{ $job->title }}</p>
                        <p class="truncate text-sm text-ink-500">{{ $job->company }}</p>
                    </div>
                    <x-save-button :job="$job" />
                </div>
            </div>
            <div class="lg:sticky lg:top-24"><x-ad-slot placement="rectangle" /></div>
        </aside>
    </div>
</x-layout>
