<x-layout title="Job search help and guides" description="Straight answers to common job search questions on JobsRightAway: costs, applying, how fresh jobs are, remote work from India, job alerts and posting a job." :canonical="route('help.index')">
    <x-slot:head>
        @php
        $helpSchema = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => route('help.index').'#page',
                    'url' => route('help.index'),
                    'name' => 'Job search help and guides',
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
            <h1 class="mt-3 text-5xl font-extrabold">Job search help and guides</h1>
            <p class="mt-5 text-lg text-white/65">Short, straight answers to the questions people ask before they search, apply or post a job on {{ config('seo.name') }}.</p>
        </div>
    </section>

    <div class="container-page mt-12 max-w-5xl"><x-ad-slot placement="leaderboard" /></div>

    <div class="container-page mt-12 grid max-w-5xl gap-6 md:grid-cols-2">
        @foreach ($articles as $article)
            <article class="card p-6">
                <h2 class="font-display text-lg font-bold"><a href="{{ route('help.show', $article['slug']) }}" class="hover:text-brand-700">{{ $article['question'] }}</a></h2>
                <p class="mt-2 text-sm text-ink-600">{{ \Illuminate\Support\Str::limit($article['answer'], 150) }}</p>
                <a href="{{ route('help.show', $article['slug']) }}" class="mt-4 inline-flex text-sm font-semibold text-brand-700 hover:text-brand-600">Read the answer →</a>
            </article>
        @endforeach
    </div>
</x-layout>
