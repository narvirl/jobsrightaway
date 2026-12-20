{{-- Adsterra Native Banner. Adsterra fills one container per page, so only the first one on a page renders. --}}
@php
    $key = config('ads.provider') === 'adsterra' ? config('ads.adsterra.native.key') : null;
    $render = filled($key) && ! request()->attributes->get('ads.native-rendered');
    if ($render) {
        request()->attributes->set('ads.native-rendered', true);
    }
@endphp

@if ($render)
    <aside {{ $attributes->class('ad-slot') }} aria-label="Advertisement" data-ad="native">
        <span class="ad-slot-label">Advertisement</span>
        <div id="container-{{ $key }}" class="min-h-[120px]"></div>
        {{-- loadAfterPageLoad() is defined in the layout head: the ad script starts after the page has loaded. --}}
        <script>loadAfterPageLoad(@js(str_replace('{key}', rawurlencode($key), config('ads.adsterra.native.script_url'))));</script>
    </aside>
@endif
