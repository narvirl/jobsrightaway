@props(['title', 'subtitle' => null])

@php
    $links = [
        ['account.dashboard', 'Dashboard', 'M3 12 12 3l9 9M5 10v10h14V10'],
        ['account.profile', 'My profile', 'M20 21a8 8 0 1 0-16 0M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z'],
        ['account.saved', 'Saved jobs', 'M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z'],
        ['account.jobs.index', 'My job posts', 'M20 7H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2zM16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2'],
        ['account.settings', 'Settings', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.8 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.8-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0-1.2-2.8H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 2.8-1.2V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.8 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.8H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z'],
    ];
@endphp

<x-layout :title="$title" robots="noindex, nofollow" :ads="false">
    <div class="border-b border-ink-100 bg-white">
        <div class="container-page flex items-center gap-4 py-8">
            <span class="grid size-14 place-items-center rounded-2xl bg-brand-600 font-display text-xl font-extrabold text-white">{{ auth()->user()->initials() }}</span>
            <div>
                <h1 class="text-2xl font-extrabold sm:text-3xl">{{ $title }}</h1>
                @if ($subtitle)<p class="text-sm text-ink-500">{{ $subtitle }}</p>@endif
            </div>
        </div>
    </div>

    <div class="container-page grid grid-cols-1 gap-8 py-8 lg:grid-cols-12">
        <nav class="lg:col-span-3" aria-label="Account">
            <ul class="scrollbar-none flex gap-1 overflow-x-auto lg:sticky lg:top-24 lg:flex-col">
                @foreach ($links as [$route, $label, $icon])
                    <li>
                        <a href="{{ route($route) }}" @class([
                            'flex items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-semibold whitespace-nowrap transition',
                            'bg-ink-900 text-white' => request()->routeIs(str_replace('.index', '.*', $route)),
                            'text-ink-600 hover:bg-white hover:text-ink-900' => ! request()->routeIs(str_replace('.index', '.*', $route)),
                        ]) @if (request()->routeIs(str_replace('.index', '.*', $route))) aria-current="page" @endif>
                            <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}"/></svg>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <div class="min-w-0 lg:col-span-9">
            {{ $slot }}
        </div>
    </div>
</x-layout>
