<x-layout title="You’re all set" robots="noindex, nofollow">
    <section class="relative overflow-hidden bg-ink-950 pt-8 pb-32 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="animate-float absolute -top-32 left-1/3 size-[30rem] rounded-full bg-lime-accent/20 blur-[120px]"></div>
        <div class="container-page relative text-center">
            @if ($job)
                <div class="flex justify-center"><x-journey :current="4" dark /></div>
            @endif
            <p class="mt-10 text-6xl" aria-hidden="true">🎉</p>
            <h1 class="mt-4 text-4xl font-extrabold sm:text-5xl">You’re all set, {{ \Illuminate\Support\Str::of($profile->full_name)->before(' ') }}!</h1>
            <p class="mx-auto mt-3 max-w-xl text-white/60">
                @if ($profile->alerts_consent && $profile->alert_frequency !== 'never')
                    Your {{ $profile->alert_frequency }} job alerts are on.
                @else
                    Your profile is saved.
                @endif
                @if ($job) Last step: send your application on {{ $job->company }}’s site. @endif
            </p>
            @if ($job)
                <a href="{{ route('jobs.go', $job) }}" target="_blank" rel="noopener nofollow" class="btn-lime mt-8 px-10 py-4 text-lg">Apply on {{ $job->company }}’s site ↗</a>
                <p class="mt-3 text-xs text-white/40">Opens the original posting in a new tab</p>
            @endif
        </div>
    </section>

    <div class="container-page relative z-10 -mt-16 grid gap-8 lg:grid-cols-12">
        <section class="lg:col-span-8" aria-labelledby="recommended">
            <div class="card p-6 sm:p-8">
                <h2 id="recommended" class="text-2xl font-extrabold">Picked for you</h2>
                <p class="mt-1 text-sm text-ink-500">Based on your skills{{ $job ? ' and the role you viewed' : '' }}.</p>
                <div class="mt-6 grid gap-4">
                    @forelse ($recommended as $other)
                        <x-job-card :job="$other" />
                        @if ($loop->iteration === 3)
                            <x-ad-slot placement="in-feed" />
                        @endif
                    @empty
                        <p class="text-ink-500">We’ll email you as soon as matching jobs land.</p>
                    @endforelse
                </div>
                <a href="{{ route('jobs.index') }}" class="btn-dark mt-6">Keep browsing jobs →</a>
            </div>
        </section>
        <aside class="space-y-6 lg:col-span-4">
            <x-ad-slot placement="rectangle" />
            <div class="lg:sticky lg:top-24"><x-ad-slot placement="sidebar" /></div>
        </aside>
    </div>
</x-layout>
