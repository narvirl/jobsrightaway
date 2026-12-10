@props(['current' => 1, 'dark' => false])

@php
    $steps = ['Review the role', 'Prepare', 'Your profile', 'Apply on employer site'];
@endphp

<ol {{ $attributes->class('flex items-center gap-2 text-xs font-semibold sm:gap-3') }} aria-label="Application journey">
    @foreach ($steps as $index => $label)
        @php($number = $index + 1)
        <li class="flex items-center gap-2 sm:gap-3" @if ($number === $current) aria-current="step" @endif>
            <span @class([
                'grid size-7 shrink-0 place-items-center rounded-full ring-1 transition',
                'bg-lime-accent text-ink-900 ring-lime-accent' => $number < $current,
                'bg-brand-600 text-white ring-brand-600 shadow-lift' => $number === $current,
                $dark ? 'text-white/50 ring-white/20' : 'bg-white text-ink-400 ring-ink-200' => $number > $current,
            ])>
                @if ($number < $current)
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m5 12 5 5 9-10"/></svg>
                @else
                    {{ $number }}
                @endif
            </span>
            <span @class([
                'hidden md:inline',
                $dark ? ($number === $current ? 'text-white' : 'text-white/50') : ($number === $current ? 'text-ink-900' : 'text-ink-400'),
            ])>{{ $label }}</span>
            @if (! $loop->last)
                <span @class(['h-px w-5 sm:w-10', $dark ? 'bg-white/20' : 'bg-ink-200'])></span>
            @endif
        </li>
    @endforeach
</ol>
