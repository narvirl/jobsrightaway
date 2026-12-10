@props(['job'])

@php($saved = auth()->check() && in_array($job->id, auth()->user()->savedJobIds(), true))

@auth
    <form method="POST" action="{{ route('jobs.save', $job) }}" data-save-form {{ $attributes->class('relative z-10') }}>
        @csrf
        <button type="submit" data-saved="{{ $saved ? '1' : '0' }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                aria-label="{{ $saved ? 'Remove from saved jobs' : 'Save job' }}"
                class="group/save grid size-9 place-items-center rounded-full border border-ink-100 bg-white text-ink-400 transition hover:border-brand-200 hover:text-brand-600 aria-pressed:border-brand-100 aria-pressed:bg-brand-50 aria-pressed:text-brand-600">
            <svg class="size-[18px] transition group-active/save:scale-75 group-aria-pressed/save:fill-current" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/></svg>
        </button>
    </form>
@else
    <a href="{{ route('login', ['return' => url()->current()]) }}" {{ $attributes->class('relative z-10 grid size-9 place-items-center rounded-full border border-ink-100 bg-white text-ink-400 transition hover:border-brand-200 hover:text-brand-600') }} aria-label="Sign in to save this job" title="Sign in to save jobs">
        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/></svg>
    </a>
@endauth
