{{--
    Google tag for the public site: Google Tag Manager when GTM_CONTAINER_ID is set, otherwise the GA4 gtag
    snippet when GA_MEASUREMENT_ID is set, never both. Either way the site sends the events the admin
    analytics page reports on: view_job (job pages), apply_click (links to an employer's application page)
    and the sign_up / login events AuthController queues in the session. With GTM they arrive in the
    dataLayer as {event: name, ...params} for GTM's own GA4 event tags.
--}}
@php
    $analytics = app(\App\Services\GoogleAnalytics::class);
    $tagManagerId = $analytics->tagManagerId();
    $measurementId = $tagManagerId ? null : $analytics->measurementId();
@endphp
@if ($tagManagerId || $measurementId)
    @php($queuedEvents = [...\App\Services\GoogleAnalytics::pullQueuedEvents(), ...($events ?? [])])
    <script>
        window.dataLayer = window.dataLayer || [];
        @if ($tagManagerId)
            function trackEvent(name, params) { dataLayer.push(Object.assign({ event: name }, params)); }
            dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
        @else
            function gtag() { dataLayer.push(arguments); }
            function trackEvent(name, params) { gtag('event', name, params); }
            gtag('js', new Date());
            gtag('config', @json($measurementId));
        @endif
        @foreach ($queuedEvents as [$eventName, $eventParams])
            trackEvent(@json($eventName), @json((object) $eventParams));
        @endforeach
        document.addEventListener('click', function (event) {
            var link = event.target.closest && event.target.closest('a[href]');
            var match = link && new URL(link.href, location.href).pathname.match(/^\/jobs\/([^/]+)\/go$/);
            if (match) {
                trackEvent('apply_click', { job_slug: match[1], transport_type: 'beacon' });
            }
        });
    </script>
    {{-- loadAfterPageLoad() is defined in the layout head; events pushed before the tag loads wait in dataLayer. --}}
    @if ($tagManagerId)
        <script>loadAfterPageLoad('https://www.googletagmanager.com/gtm.js?id={{ $tagManagerId }}');</script>
    @else
        <script>loadAfterPageLoad('https://www.googletagmanager.com/gtag/js?id={{ $measurementId }}');</script>
    @endif
@endif
