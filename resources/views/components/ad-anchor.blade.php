{{-- Sticky banner at the bottom of phone screens, with a close button. Only for the interim network. --}}
@php
    $key = config('ads.provider') === 'adsterra'
        ? collect(config('ads.adsterra.placements.anchor.mobile', []))->first(fn (string $size) => filled(config("ads.adsterra.keys.{$size}")))
        : null;
@endphp

@if ($key)
    @php([$width, $height] = array_map('intval', explode('x', $key)))
    <div class="h-16 md:hidden" aria-hidden="true"></div>
    <aside id="ad-anchor" class="fixed inset-x-0 bottom-0 z-40 flex justify-center border-t border-ink-100 bg-white/95 py-1 shadow-lg md:hidden" aria-label="Advertisement" data-ad="anchor">
        <iframe data-ad-frame="{{ route('ads.frame', $key) }}"
                title="Advertisement"
                width="{{ $width }}" height="{{ $height }}"
                style="border:0;max-width:100%"
                scrolling="no"></iframe>
        <button type="button" data-ad-close="#ad-anchor" class="absolute -top-7 right-2 rounded-t-md border border-b-0 border-ink-100 bg-white px-2 py-0.5 text-sm text-ink-500" aria-label="Close advertisement">✕</button>
    </aside>
@endif
