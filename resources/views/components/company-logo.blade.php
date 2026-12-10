@props(['job', 'size' => 'md'])

@php
    $sizes = ['sm' => 'size-10 text-xs rounded-xl', 'md' => 'size-12 text-sm rounded-2xl', 'lg' => 'size-16 text-lg rounded-2xl'];
    $hue = $job->companyHue();
@endphp

<span {{ $attributes->class(['grid shrink-0 place-items-center font-display font-extrabold text-white shadow-sm', $sizes[$size]]) }}
      style="background: linear-gradient(135deg, hsl({{ $hue }} 70% 55%), hsl({{ ($hue + 40) % 360 }} 75% 38%))"
      aria-hidden="true">{{ $job->companyInitials() }}</span>
