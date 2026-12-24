@php
    $email = config('seo.contact_email');
    $linkedIn = collect(config('seo.same_as'))->first(fn (string $url) => str_contains($url, 'linkedin.com'));
@endphp
<x-layout title="Contact us" description="Contact JobsRightAway by email at {{ $email }} for help with your account or job alerts, corrections to a job listing, employer questions and partnerships." :canonical="route('contact')">
    <x-slot:head>
        @php
        $contactSchema = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'ContactPage',
            '@id' => route('contact').'#page',
            'url' => route('contact'),
            'name' => 'Contact '.config('seo.name'),
            'isPartOf' => ['@id' => route('home').'#website'],
            'about' => ['@id' => route('home').'#organization'],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        @endphp
        <script type="application/ld+json">{!! $contactSchema !!}</script>
    </x-slot:head>

    <section class="relative overflow-hidden bg-ink-950 py-20 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="container-page relative max-w-3xl">
            <p class="eyebrow !text-lime-accent">Contact</p>
            <h1 class="mt-3 text-5xl font-extrabold">Talk to a person.</h1>
            <p class="mt-5 text-lg text-white/65">Email us and a real person reads it, usually within two working days.</p>
            <a href="mailto:{{ $email }}" class="btn-lime mt-8 px-7 py-3.5 text-base">{{ $email }}</a>
        </div>
    </section>

    <div class="container-page mt-12 grid grid-cols-1 max-w-5xl gap-6 md:grid-cols-3">
        @foreach ([
            ['Job seekers', 'Trouble with your account, saved jobs or job alerts? Tell us the email address you signed up with.'],
            ['Wrong or closed job', 'Send the job’s link and what is wrong with it. We fix or remove listings that are out of date.'],
            ['Employers and partners', 'Questions about a job you posted, or a partnership idea? Include your company name.'],
        ] as [$heading, $text])
            <div class="card p-6">
                <h2 class="font-display text-lg font-bold">{{ $heading }}</h2>
                <p class="mt-2 text-sm text-ink-600">{{ $text }}</p>
                <a href="mailto:{{ $email }}" class="mt-3 inline-block text-sm font-semibold text-brand-700 hover:text-brand-600">{{ $email }}</a>
            </div>
        @endforeach
    </div>

    <p class="container-page mt-10 max-w-5xl text-sm text-ink-600">
        Many questions already have an answer in our <a href="{{ route('help.index') }}" class="font-semibold text-brand-700 hover:text-brand-600">help guides</a>.
        @if ($linkedIn)
            You can also follow us on <a href="{{ $linkedIn }}" rel="me noopener" target="_blank" class="font-semibold text-brand-700 hover:text-brand-600">LinkedIn</a>.
        @endif
    </p>
</x-layout>
