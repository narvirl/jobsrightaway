<x-layout title="Career guides and job search help" description="Guides to tech resumes, interviews, salary, fake offers and working in the UAE or Germany, plus short answers about using JobsRightAway." :canonical="route('help.index')">
    <x-slot:head>
        @php
        $helpSchema = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => route('help.index').'#page',
                    'url' => route('help.index'),
                    'name' => 'Career guides and job search help',
                    'isPartOf' => ['@id' => route('home').'#website'],
                    'hasPart' => collect($articles)->map(fn (array $article) => ['@type' => 'Article', 'headline' => $article['question'], 'url' => route('help.show', $article['slug'])])->values()->all(),
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Help', 'item' => route('help.index')],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        @endphp
        <script type="application/ld+json">{!! $helpSchema !!}</script>
    </x-slot:head>

    <section class="relative overflow-hidden bg-ink-950 py-20 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="container-page relative max-w-3xl">
            <p class="eyebrow !text-lime-accent">Help &amp; guides</p>
            <h1 class="mt-3 text-5xl font-extrabold">Career guides and job search help</h1>
            <p class="mt-5 text-lg text-white/65">How to write the resume, check the offer and handle the interview, plus quick answers about using {{ config('seo.name') }}.</p>
        </div>
    </section>

    <div class="container-page mt-12 max-w-5xl"><x-ad-slot placement="leaderboard" /></div>

    <section class="container-page mt-12 max-w-5xl" aria-labelledby="career">
        <h2 id="career" class="text-3xl font-extrabold">Career guides</h2>
        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
            @foreach ($guides as $article)
                <article class="card p-6">
                    <h3 class="font-display text-lg font-bold"><a href="{{ route('help.show', $article['slug']) }}" class="hover:text-brand-700">{{ $article['question'] }}</a></h3>
                    <p class="mt-2 text-sm text-ink-600">{{ $article['description'] }}</p>
                </article>
            @endforeach
        </div>
        <p class="mt-6 text-sm text-ink-600">Looking for numbers instead? See the <a href="{{ route('trends') }}" class="font-semibold text-brand-700 hover:text-brand-600">hiring trends</a> counted from our own listings.</p>
    </section>

    <section class="container-page mt-16 max-w-5xl" aria-labelledby="site-help">
        <h2 id="site-help" class="text-3xl font-extrabold">Using {{ config('seo.name') }}</h2>
        <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
            @foreach ($siteHelp as $article)
                <article class="card p-6">
                    <h3 class="font-display text-lg font-bold"><a href="{{ route('help.show', $article['slug']) }}" class="hover:text-brand-700">{{ $article['question'] }}</a></h3>
                    <p class="mt-2 text-sm text-ink-600">{{ $article['description'] }}</p>
                </article>
            @endforeach
        </div>
    </section>
</x-layout>
