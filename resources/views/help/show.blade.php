@php
    $url = route('help.show', $article['slug']);
    $ctaUrl = route($article['cta']['route'], $article['cta']['params']);
    $published = \Illuminate\Support\Carbon::parse($article['published']);
    $updated = \Illuminate\Support\Carbon::parse($article['updated']);
@endphp

<x-layout :title="$article['title']" :description="$article['description']" :canonical="$url" ogType="article">
    <x-slot:head>
        @php
        $articleSchema = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Article',
                    '@id' => $url.'#article',
                    'headline' => $article['question'],
                    'description' => $article['description'],
                    'url' => $url,
                    'mainEntityOfPage' => $url,
                    'datePublished' => $published->toDateString(),
                    'dateModified' => $updated->toDateString(),
                    'inLanguage' => 'en',
                    'image' => asset(config('seo.og_image')),
                    'author' => ['@type' => 'Organization', '@id' => route('home').'#organization', 'name' => config('seo.name'), 'url' => route('home')],
                    'publisher' => ['@type' => 'Organization', '@id' => route('home').'#organization', 'name' => config('seo.name'), 'url' => route('home'), 'logo' => ['@type' => 'ImageObject', 'url' => asset(config('seo.logo'))]],
                    'isPartOf' => ['@id' => route('home').'#website'],
                ],
                [
                    '@type' => 'FAQPage',
                    '@id' => $url.'#faq',
                    'mainEntity' => collect($article['faqs'])->map(fn (array $faq) => [
                        '@type' => 'Question',
                        'name' => $faq['question'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                    ])->all(),
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Help', 'item' => route('help.index')],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $article['title']],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        @endphp
        <script type="application/ld+json">{!! $articleSchema !!}</script>
    </x-slot:head>

    <article class="container-page max-w-3xl py-16">
        <nav aria-label="Breadcrumb" class="text-sm text-ink-400">
            <a href="{{ route('home') }}" class="hover:text-ink-900">Home</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('help.index') }}" class="hover:text-ink-900">Help</a>
        </nav>
        <h1 class="mt-3 text-4xl font-extrabold">{{ $article['question'] }}</h1>
        <p class="mt-2 text-sm text-ink-400">
            Updated <time datetime="{{ $updated->toDateString() }}">{{ $updated->format('d F Y') }}</time>
        </p>

        <div class="prose-job mt-8">
            <p class="text-lg">{{ $article['answer'] }}</p>
        </div>

        <x-ad-slot placement="in-article" class="mt-8" />

        <div class="prose-job mt-10 space-y-10">
            @include('help.articles.'.$article['slug'])

            <section>
                <h2 class="mb-4 text-xl font-bold">Frequently asked questions</h2>
                <div class="space-y-6">
                    @foreach ($article['faqs'] as $faq)
                        <div>
                            <h3 class="font-display text-lg font-bold">{{ $faq['question'] }}</h3>
                            <p class="mt-2">{{ $faq['answer'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="card mt-12 flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
            <p class="font-display text-lg font-bold">Ready for the next step?</p>
            <a href="{{ $ctaUrl }}" class="btn-primary">{{ $article['cta']['label'] }} →</a>
        </div>

        <section class="mt-12">
            <h2 class="text-xl font-bold">{{ $article['topic'] === 'career' ? 'More career guides' : 'More help' }}</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($others as $other)
                    <li><a href="{{ route('help.show', $other['slug']) }}" class="font-semibold text-brand-700 hover:text-brand-600">{{ $other['question'] }}</a></li>
                @endforeach
            </ul>
        </section>
    </article>
</x-layout>
