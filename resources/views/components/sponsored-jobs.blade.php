@props(['keywords' => null, 'location' => null, 'limit' => 3])

@inject('jooble', 'App\Services\JoobleJobs')

@php
    $sponsoredJobs = $jooble->search($keywords, $location, $limit);
@endphp

@if ($sponsoredJobs !== [])
    <section {{ $attributes->class('card p-5') }} aria-label="Sponsored jobs" data-sponsored-jobs>
        <div class="flex items-center justify-between gap-3">
            <p class="font-display text-lg font-bold">More jobs</p>
            <span class="text-xs font-medium text-ink-400">Sponsored · via Jooble</span>
        </div>
        <ul class="mt-3 divide-y divide-ink-100">
            @foreach ($sponsoredJobs as $sponsoredJob)
                <li class="py-3">
                    <a href="{{ $sponsoredJob['link'] }}" target="_blank" rel="sponsored nofollow noopener" class="group block">
                        <span class="font-semibold text-ink-900 group-hover:text-brand-700">{{ $sponsoredJob['title'] }}</span>
                        <span class="mt-0.5 block truncate text-sm text-ink-500">
                            {{ collect([$sponsoredJob['company'], $sponsoredJob['location'], $sponsoredJob['salary']])->filter()->implode(' · ') }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <p class="mt-3 text-xs text-ink-400">
            <a href="https://jooble.org" target="_blank" rel="noopener" class="hover:text-brand-700 hover:underline">Jobs by Jooble</a>
        </p>
    </section>
@endif
