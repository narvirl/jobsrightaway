@props(['placement' => 'rectangle'])

@php
    $slot = config("ads.slots.{$placement}", ['id' => null, 'height' => 250]);
    $client = config('ads.adsense_client');
    $slotId = $slot['id'] ?: config('ads.default_slot');
    $live = $client && $slotId;
@endphp

@if ($live || (config('ads.show_placeholders') && ! app()->isProduction()))
    <aside {{ $attributes->class('ad-slot') }} aria-label="Advertisement" data-ad="{{ $placement }}">
        <span class="ad-slot-label">Advertisement</span>
        @if ($live)
            <ins class="adsbygoogle block w-full"
                 style="display:block;min-height:{{ $slot['height'] }}px"
                 data-ad-client="{{ $client }}"
                 data-ad-slot="{{ $slotId }}"
                 data-ad-format="auto"
                 data-full-width-responsive="true"></ins>
        @else
            <div class="ad-slot-placeholder" style="min-height: {{ $slot['height'] }}px">
                {{ \Illuminate\Support\Str::headline($placement) }} ad · {{ $slot['height'] }}px
            </div>
        @endif
    </aside>
@endif
