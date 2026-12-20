@props(['placement' => 'rectangle'])

@php
    $slot = config("ads.slots.{$placement}", ['id' => null, 'height' => 250]);
    $client = config('ads.adsense_client');
    $slotId = $slot['id'] ?: config('ads.default_slot');

    // Interim network: the first size with a banner key wins, per screen width.
    $frames = [];
    if (config('ads.provider') === 'adsterra') {
        $keys = array_filter(config('ads.adsterra.keys', []));
        foreach (config("ads.adsterra.placements.{$placement}", []) as $screen => $sizes) {
            $size = collect($sizes)->first(fn (string $size) => isset($keys[$size]));
            if ($size) {
                [$width, $height] = array_map('intval', explode('x', $size));
                $frames[$screen] = ['size' => $size, 'width' => $width, 'height' => $height];
            }
        }
    }

    $adsterra = $frames !== [];
    $live = $adsterra || ($client && $slotId);
@endphp

@if ($live || (config('ads.show_placeholders') && ! app()->isProduction()))
    <aside {{ $attributes->class('ad-slot') }} aria-label="Advertisement" data-ad="{{ $placement }}">
        <span class="ad-slot-label">Advertisement</span>
        @if ($adsterra)
            @foreach ($frames as $screen => $frame)
                @php
                    $visibility = count($frames) === 1 ? 'flex' : ($screen === 'desktop' ? 'hidden md:flex' : 'flex md:hidden');
                @endphp
                <div class="{{ $visibility }} justify-center overflow-hidden" style="min-height: {{ $frame['height'] }}px">
                    {{-- The src is set by app.js after page load, and only for the frame that is visible. --}}
                    <iframe data-ad-frame="{{ route('ads.frame', $frame['size']) }}"
                            title="Advertisement"
                            width="{{ $frame['width'] }}" height="{{ $frame['height'] }}"
                            style="border:0;max-width:100%"
                            scrolling="no"></iframe>
                </div>
            @endforeach
        @elseif ($live)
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
