@props(['job'])

<article {{ $attributes->class('group card relative flex gap-4 p-5 transition duration-200 hover:-translate-y-0.5 hover:border-brand-100 hover:shadow-lift') }}>
    <x-company-logo :job="$job" />
    <div class="min-w-0 flex-1">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="font-display text-lg leading-snug font-bold text-ink-900 group-hover:text-brand-700">
                    <a href="{{ route('jobs.show', $job) }}" class="after:absolute after:inset-0 after:rounded-card">{{ $job->title }}</a>
                </h3>
                <p class="mt-0.5 truncate text-sm font-medium text-ink-500">{{ $job->company }}</p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                @if ($job->isFresh())
                    <span class="chip-lime">New</span>
                @endif
                <x-save-button :job="$job" />
            </div>
        </div>

        <div class="mt-3 flex flex-wrap gap-1.5">
            @if ($job->location)
                <span class="chip max-w-[16rem] truncate">
                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    <span class="truncate">{{ $job->location }}</span>
                </span>
            @endif
            <span class="chip-brand">{{ $job->work_mode->label() }}</span>
            <span class="chip">{{ $job->job_type->label() }}</span>
            @if ($job->salaryLabel())
                <span class="chip border-emerald-100 bg-emerald-50 text-emerald-700">{{ $job->salaryLabel() }}</span>
            @endif
        </div>

        <div class="mt-3 flex items-center justify-between gap-3">
            <div class="flex min-w-0 flex-wrap gap-x-3 gap-y-1 text-xs font-medium text-ink-400">
                @foreach ($job->skills->take(4) as $skill)
                    <span>#{{ $skill->name }}</span>
                @endforeach
            </div>
            <time class="shrink-0 text-xs text-ink-400" datetime="{{ $job->posted_at?->toDateString() }}">{{ $job->posted_at?->diffForHumans(short: true) ?? 'Recently' }}</time>
        </div>
    </div>
</article>
