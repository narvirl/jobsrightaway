{{--
    Google Analytics 4, only when GA_MEASUREMENT_ID is set. Sends page views plus the events the admin
    analytics page reports on: view_job (job pages), apply_click (links to an employer's application page)
    and the sign_up / login events that AuthController queues in the session.
--}}
@php($measurementId = app(\App\Services\GoogleAnalytics::class)->measurementId())
@if ($measurementId)
    @php($queuedEvents = [...\App\Services\GoogleAnalytics::pullQueuedEvents(), ...($events ?? [])])
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $measurementId }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', @json($measurementId));
        @foreach ($queuedEvents as [$eventName, $eventParams])
            gtag('event', @json($eventName), @json((object) $eventParams));
        @endforeach
        document.addEventListener('click', function (event) {
            var link = event.target.closest && event.target.closest('a[href]');
            var match = link && new URL(link.href, location.href).pathname.match(/^\/jobs\/([^/]+)\/go$/);
            if (match) {
                gtag('event', 'apply_click', { job_slug: match[1], transport_type: 'beacon' });
            }
        });
    </script>
@endif
