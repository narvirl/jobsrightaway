@props(['keywords' => null, 'location' => null, 'limit' => 3])

@inject('careerjet', 'App\Services\CareerjetJobs')

@php
    $partnerJobs = $careerjet->search($keywords, $location, (string) request()->ip(), (string) request()->userAgent(), $limit);
@endphp

@if ($partnerJobs !== [])
    <section {{ $attributes->class('card p-5') }} aria-label="Jobs from Careerjet" data-careerjet-jobs>
        <div class="flex items-center justify-between gap-3">
            <p class="font-display text-lg font-bold">Even more jobs</p>
            <span class="text-xs font-medium text-ink-400">Sponsored · via Careerjet</span>
        </div>
        <ul class="mt-3 divide-y divide-ink-100">
            @foreach ($partnerJobs as $partnerJob)
                <li class="py-3">
                    <a href="{{ $partnerJob['link'] }}" target="_blank" rel="sponsored nofollow noopener" class="group block">
                        <span class="font-semibold text-ink-900 group-hover:text-brand-700">{{ $partnerJob['title'] }}</span>
                        <span class="mt-0.5 block truncate text-sm text-ink-500">
                            {{ collect([$partnerJob['company'], $partnerJob['location'], $partnerJob['salary']])->filter()->implode(' · ') }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <p class="mt-3 text-xs text-ink-400">
            <a href="https://www.careerjet.com" target="_blank" rel="noopener" class="hover:text-brand-700 hover:underline">Jobs by Careerjet</a>
        </p>
    </section>
@endif
