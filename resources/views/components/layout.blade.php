@props([
    'title' => null,
    'description' => 'Fresh tech jobs from hundreds of companies, updated every day. Search remote, hybrid and on-site roles by skill, location and job type.',
    'canonical' => null,
    'robots' => 'index, follow, max-image-preview:large, max-snippet:-1',
    'ogType' => 'website',
    'image' => null,
    'imageAlt' => null,
    'analyticsEvents' => [],
    'ads' => true,
])

@php
    $siteName = config('seo.name');
    $suffix = " · {$siteName}";
    $fullTitle = match (true) {
        ! $title => "{$siteName} — ".config('seo.tagline'),
        mb_strlen($title.$suffix) <= 60 => $title.$suffix,
        default => rtrim(mb_substr($title, 0, 59 - mb_strlen($suffix))).'…'.$suffix,
    };
    $metaDescription = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($description))), 154, '…');
    $canonicalUrl = $canonical ?? url()->current();
    $shareImage = $image ?? asset(config('seo.og_image'));
    $shareImageAlt = $imageAlt ?? "{$siteName}: ".config('seo.tagline');
    $siteSchema = json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'Organization',
                '@id' => route('home').'#organization',
                'name' => $siteName,
                'alternateName' => config('seo.alternate_name'),
                'url' => route('home'),
                'logo' => ['@type' => 'ImageObject', 'url' => asset(config('seo.logo')), 'width' => 512, 'height' => 512],
                'description' => 'Job search site that collects tech and professional job openings from company career pages and job boards every day. Free for job seekers and employers.',
                'areaServed' => 'Worldwide',
                'sameAs' => config('seo.same_as') ?: null,
                'email' => config('seo.contact_email'),
                'telephone' => config('seo.contact_phone'),
                'contactPoint' => array_filter([
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer support',
                    'email' => config('seo.contact_email'),
                    'telephone' => config('seo.contact_phone'),
                    'url' => route('contact'),
                    'availableLanguage' => ['English'],
                ]),
            ]),
            [
                '@type' => 'WebSite',
                '@id' => route('home').'#website',
                'url' => route('home'),
                'name' => $siteName,
                'alternateName' => config('seo.alternate_name'),
                'inLanguage' => 'en',
                'publisher' => ['@id' => route('home').'#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('jobs.index').'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:image" content="{{ $shareImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $shareImageAlt }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $shareImage }}">
    <meta name="twitter:image:alt" content="{{ $shareImageAlt }}">
    <link rel="sitemap" type="application/xml" href="{{ route('sitemap') }}">
    <link rel="alternate" type="text/plain" title="llms.txt" href="{{ route('llms') }}">
    <link rel="alternate" type="text/markdown" title="This page as Markdown" href="{{ $canonicalUrl }}">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='9' fill='%230d1226'/><circle cx='22' cy='10' r='4' fill='%23c8f560'/><path d='M9 21c2 3 8 3 10-1' stroke='white' stroke-width='3' fill='none' stroke-linecap='round'/></svg>">
    <link rel="apple-touch-icon" href="{{ asset(config('seo.logo')) }}">
    <script type="application/ld+json">{!! $siteSchema !!}</script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Ad and tag scripts start once the page has loaded, so they don't hold up its first paint on phones. --}}
    <script>
        function loadAfterPageLoad(src, crossOrigin) {
            var load = function () {
                var script = document.createElement('script');
                script.async = true;
                script.src = src;
                if (crossOrigin) {
                    script.crossOrigin = 'anonymous';
                }
                document.head.appendChild(script);
            };
            var schedule = function () {
                'requestIdleCallback' in window ? requestIdleCallback(load, { timeout: 1500 }) : setTimeout(load, 1);
            };
            document.readyState === 'complete' ? schedule() : window.addEventListener('load', schedule);
        }
    </script>
    @if (config('ads.adsense_client'))
        <meta name="google-adsense-account" content="{{ config('ads.adsense_client') }}">
        @if ($ads)
            <link rel="preconnect" href="https://pagead2.googlesyndication.com" crossorigin>
            <script>loadAfterPageLoad('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ config('ads.adsense_client') }}', true);</script>
        @endif
    @endif
    @include('partials.google-analytics', ['events' => $analyticsEvents])
    {{ $head ?? '' }}
</head>
<body class="min-h-screen font-sans">
    @if ($tagManagerId = app(\App\Services\GoogleAnalytics::class)->tagManagerId())
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $tagManagerId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 btn-lime">Skip to content</a>

    @php
        $user = auth()->user();
        $navLink = fn (bool $active) => 'relative px-1 py-2 text-sm font-semibold whitespace-nowrap transition '.($active ? 'text-ink-900 after:absolute after:inset-x-0 after:-bottom-[19px] after:h-0.5 after:rounded-full after:bg-brand-600' : 'text-ink-500 hover:text-ink-900');
        $isRemote = request()->route('landing') === 'remote-jobs';
        $isIndia = request()->route('landing') === 'jobs-in-india';
    @endphp
    <header class="sticky top-0 z-40 border-b border-ink-100 bg-white/95 backdrop-blur-xl">
        <div class="container-page flex h-[68px] items-center gap-4 sm:gap-8">
            <a href="{{ route('home') }}" class="group flex shrink-0 items-center gap-2.5" aria-label="{{ $siteName }} home">
                <span class="relative grid size-9 place-items-center rounded-xl bg-ink-900 text-white transition group-hover:rotate-6">
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 15c2 3 8 3 10-1"/></svg>
                    <span class="absolute -top-1 -right-1 size-3 rounded-full bg-lime-accent ring-2 ring-white"></span>
                </span>
                <span class="font-display text-lg font-extrabold tracking-tight text-ink-900">jobs<span class="text-brand-600">right</span>away</span>
            </a>

            <nav class="hidden h-full items-center gap-5 lg:flex xl:gap-7" aria-label="Main">
                <a href="{{ route('jobs.index') }}" class="{{ $navLink((request()->routeIs('jobs.*') || request()->routeIs('landing')) && ! $isRemote && ! $isIndia) }}">Find Jobs</a>
                <a href="{{ route('companies.index') }}" class="{{ $navLink(request()->routeIs('companies.*')) }}">Companies</a>
                <a href="{{ app(\App\Services\LandingPages::class)->url(['mode' => ['remote']]) }}" class="{{ $navLink($isRemote) }}">Remote Jobs</a>
                <a href="{{ app(\App\Services\LandingPages::class)->url(['india' => 1]) }}" class="{{ $navLink($isIndia) }}">Jobs in India</a>
                <details class="group relative" data-dropdown>
                    <summary class="flex cursor-pointer list-none items-center gap-1 text-sm font-semibold text-ink-500 transition hover:text-ink-900 group-open:text-ink-900">
                        Browse
                        <svg class="size-4 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="absolute top-full left-1/2 mt-5 grid w-[640px] -translate-x-1/2 grid-cols-3 gap-6 rounded-2xl border border-ink-100 bg-white p-6 shadow-lift">
                        <div class="col-span-2">
                            <p class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">By category</p>
                            <ul class="grid grid-cols-2 gap-0.5">
                                @foreach (\App\Enums\JobCategory::cases() as $category)
                                    @continue($category === \App\Enums\JobCategory::Other)
                                    <li><a href="{{ app(\App\Services\LandingPages::class)->url(['category' => $category->value]) }}" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-ink-700 hover:bg-ink-50 hover:text-ink-900"><span class="text-base">{{ $category->icon() }}</span>{{ $category->label() }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="space-y-5">
                            <div>
                                <p class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">By level</p>
                                <ul class="space-y-0.5 text-sm">
                                    @foreach (\App\Enums\ExperienceLevel::cases() as $level)
                                        <li><a href="{{ app(\App\Services\LandingPages::class)->url(['level' => [$level->value]]) }}" class="block rounded-lg px-2 py-1.5 text-ink-700 hover:bg-ink-50 hover:text-ink-900">{{ $level->label() }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                            <div>
                                <p class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Quick links</p>
                                <ul class="space-y-0.5 text-sm">
                                    <li><a href="{{ app(\App\Services\LandingPages::class)->url(['posted' => 1]) }}" class="block rounded-lg px-2 py-1.5 text-ink-700 hover:bg-ink-50">Posted today</a></li>
                                    <li><a href="{{ app(\App\Services\LandingPages::class)->url(['type' => ['internship']]) }}" class="block rounded-lg px-2 py-1.5 text-ink-700 hover:bg-ink-50">Internships</a></li>
                                    <li><a href="{{ app(\App\Services\LandingPages::class)->url(['type' => ['contract']]) }}" class="block rounded-lg px-2 py-1.5 text-ink-700 hover:bg-ink-50">Contract</a></li>
                                    <li><a href="{{ route('help.index') }}" class="block rounded-lg px-2 py-1.5 text-ink-700 hover:bg-ink-50">Career guides</a></li>
                                    <li><a href="{{ route('trends') }}" class="block rounded-lg px-2 py-1.5 text-ink-700 hover:bg-ink-50">Hiring trends</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </details>
            </nav>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <a href="{{ route('employer.create') }}" class="hidden items-center gap-2 rounded-full border border-ink-100 px-3.5 py-2 text-sm font-semibold whitespace-nowrap text-ink-800 transition hover:border-brand-500 hover:text-brand-700 md:flex">
                    Post a job <span class="rounded-full bg-lime-accent px-1.5 py-0.5 text-[10px] font-extrabold tracking-wide text-ink-900 uppercase">Free</span>
                </a>
                <a href="{{ $user ? route('account.profile').'#alerts' : route('profile.step', 1) }}" class="hidden items-center gap-1.5 rounded-full px-3 py-2 text-sm font-semibold whitespace-nowrap text-ink-600 transition hover:bg-ink-50 hover:text-ink-900 2xl:flex">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                    Job alerts
                </a>

                @auth
                    @php($savedCount = count($user->savedJobIds()))
                    <a href="{{ route('account.saved') }}" class="relative grid size-10 place-items-center rounded-full text-ink-600 transition hover:bg-ink-50 hover:text-ink-900" aria-label="Saved jobs ({{ $savedCount }})">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7z"/></svg>
                        <span data-saved-count @class(['absolute top-0.5 right-0.5 grid min-w-[18px] place-items-center rounded-full bg-brand-600 px-1 text-[10px] font-bold text-white', 'hidden' => $savedCount === 0])>{{ $savedCount }}</span>
                    </a>
                    <details class="relative" data-dropdown>
                        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full py-1 pr-2 pl-1 transition hover:bg-ink-50">
                            <span class="grid size-9 place-items-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ $user->initials() }}</span>
                            <svg class="hidden size-4 text-ink-400 sm:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div class="absolute right-0 mt-3 w-64 rounded-2xl border border-ink-100 bg-white p-2 shadow-lift">
                            <div class="border-b border-ink-100 px-3 pt-2 pb-3">
                                <p class="truncate text-sm font-bold text-ink-900">{{ $user->name }}</p>
                                <p class="truncate text-xs text-ink-400">{{ $user->email }}</p>
                            </div>
                            <nav class="py-1 text-sm" aria-label="Account">
                                @foreach ([['account.dashboard', 'Dashboard'], ['account.profile', 'My profile'], ['account.saved', 'Saved jobs'], ['account.jobs.index', 'My job posts'], ['account.settings', 'Settings']] as [$route, $label])
                                    <a href="{{ route($route) }}" class="block rounded-lg px-3 py-2 text-ink-700 hover:bg-ink-50 hover:text-ink-900">{{ $label }}</a>
                                @endforeach
                            </nav>
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-ink-100 pt-1">
                                @csrf
                                <button class="w-full rounded-lg px-3 py-2 text-left text-sm text-ink-700 hover:bg-ink-50">Sign out</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded-full px-4 py-2 text-sm font-semibold whitespace-nowrap text-ink-700 transition hover:bg-ink-50 sm:inline-flex">Sign in</a>
                    <a href="{{ route('register') }}" class="btn-dark !px-4 !py-2 !text-sm whitespace-nowrap sm:!px-5"><span class="sm:hidden">Sign up</span><span class="hidden sm:inline">Create account</span></a>
                @endauth

                <button type="button" data-toggle="#mobile-nav" class="grid size-10 place-items-center rounded-full text-ink-700 hover:bg-ink-50 lg:hidden" aria-label="Open menu" aria-expanded="false">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>
        </div>

        <nav id="mobile-nav" class="hidden border-t border-ink-100 bg-white lg:hidden" aria-label="Mobile">
            <div class="container-page grid grid-cols-1 gap-1 py-3 text-sm font-semibold text-ink-700">
                <a href="{{ route('jobs.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-ink-50">Find Jobs</a>
                <a href="{{ route('companies.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-ink-50">Companies</a>
                <a href="{{ app(\App\Services\LandingPages::class)->url(['mode' => ['remote']]) }}" class="rounded-lg px-3 py-2.5 hover:bg-ink-50">Remote Jobs</a>
                <a href="{{ app(\App\Services\LandingPages::class)->url(['india' => 1]) }}" class="rounded-lg px-3 py-2.5 hover:bg-ink-50">Jobs in India</a>
                <a href="{{ route('home') }}#categories" class="rounded-lg px-3 py-2.5 hover:bg-ink-50">Browse categories</a>
                <a href="{{ route('help.index') }}" class="rounded-lg px-3 py-2.5 hover:bg-ink-50">Career guides</a>
                <a href="{{ route('trends') }}" class="rounded-lg px-3 py-2.5 hover:bg-ink-50">Hiring trends</a>
                <a href="{{ $user ? route('account.profile').'#alerts' : route('profile.step', 1) }}" class="rounded-lg px-3 py-2.5 hover:bg-ink-50">Job alerts</a>
                <a href="{{ route('employer.create') }}" class="rounded-lg px-3 py-2.5 hover:bg-ink-50">Post a job (free)</a>
                @guest
                    <a href="{{ route('login') }}" class="mt-2 btn-ghost">Sign in</a>
                @endguest
            </div>
        </nav>
    </header>

    @if (session('status'))
        <div class="animate-rise fixed top-20 right-4 z-50 max-w-sm" role="status" data-toast>
            <p class="flex items-center gap-3 rounded-2xl bg-ink-900 px-5 py-3.5 text-sm font-medium text-white shadow-lift">
                <svg class="size-5 shrink-0 text-lime-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m5 12 5 5 9-10"/></svg>
                {{ session('status') }}
            </p>
        </div>
    @endif

    <main id="main">
        {{ $slot }}
    </main>

    @if ($ads)
        <div class="container-page mt-16">
            <x-ad-slot placement="footer" />
        </div>
    @endif

    <footer class="mt-8 bg-ink-950 text-white/60">
        <div class="container-page grid grid-cols-1 gap-10 py-14 md:grid-cols-5">
            <div class="md:col-span-2">
                <p class="font-display text-2xl font-extrabold text-white">jobs<span class="text-lime-accent">right</span>away</p>
                <p class="mt-3 max-w-sm text-sm leading-6">Fresh roles from hundreds of company career pages, job boards and employers who post here directly, refreshed every day. Free for job seekers and employers, always.</p>
                <p class="mt-4 text-sm">Questions? Email <a class="font-semibold text-white hover:text-lime-accent" href="mailto:{{ config('seo.contact_email') }}">{{ config('seo.contact_email') }}</a></p>
                @if (config('seo.coffee_url'))
                    <a href="{{ config('seo.coffee_url') }}" target="_blank" rel="noopener" class="mt-5 inline-block"><img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" alt="Buy Me A Coffee" width="174" height="49" loading="lazy" decoding="async" style="height:49px;width:174px"></a>
                @endif
            </div>
            <div>
                <p class="mb-3 text-sm font-semibold text-white">Explore</p>
                <ul class="space-y-2 text-sm">
                    <li><a class="hover:text-white" href="{{ route('jobs.index') }}">All jobs</a></li>
                    <li><a class="hover:text-white" href="{{ app(\App\Services\LandingPages::class)->url(['mode' => ['remote']]) }}">Remote jobs</a></li>
                    <li><a class="hover:text-white" href="{{ app(\App\Services\LandingPages::class)->url(['india' => 1]) }}">Jobs in India</a></li>
                    <li><a class="hover:text-white" href="{{ app(\App\Services\LandingPages::class)->url(['posted' => 1]) }}">Posted today</a></li>
                    @foreach (array_slice(app(\App\Services\LandingPages::class)->popular(), 2) as $popularSearch)
                        <li><a class="hover:text-white" href="{{ route('landing', $popularSearch['slug']) }}">{{ $popularSearch['h1'] }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="mb-3 text-sm font-semibold text-white">Help &amp; guides</p>
                <ul class="space-y-2 text-sm">
                    @foreach (app(\App\Services\HelpCenter::class)->byTopic(\App\Services\HelpCenter::TOPIC_SITE) as $helpArticle)
                        <li><a class="hover:text-white" href="{{ route('help.show', $helpArticle['slug']) }}">{{ $helpArticle['title'] }}</a></li>
                    @endforeach
                    <li><a class="hover:text-white" href="{{ route('help.index') }}">Career guides and help</a></li>
                    <li><a class="hover:text-white" href="{{ route('trends') }}">Hiring trends</a></li>
                </ul>
            </div>
            <div>
                <p class="mb-3 text-sm font-semibold text-white">Company</p>
                <ul class="space-y-2 text-sm">
                    <li><a class="hover:text-white" href="{{ route('about') }}">About</a></li>
                    <li><a class="hover:text-white" href="{{ route('contact') }}">Contact us</a></li>
                    <li><a class="hover:text-white" href="{{ route('privacy') }}">Privacy policy</a></li>
                    <li><a class="hover:text-white" href="{{ route('terms') }}">Terms &amp; conditions</a></li>
                    <li><a class="hover:text-white" href="{{ route('companies.index') }}">Companies</a></li>
                    <li><a class="hover:text-white" href="{{ route('employer.create') }}">Post a job for free</a></li>
                    <li><a class="hover:text-white" href="{{ auth()->check() ? route('account.dashboard') : route('register') }}">{{ auth()->check() ? 'My account' : 'Create account' }}</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-page flex flex-col gap-2 py-6 text-xs sm:flex-row sm:items-center sm:justify-between">
                <p>© {{ now()->year }} {{ $siteName }}. Listings are aggregated from public sources and belong to their respective employers.</p>
                <p class="shrink-0" data-visitor-count><span class="font-semibold text-white">{{ number_format($visitorCount) }}</span> {{ \Illuminate\Support\Str::plural('visitor', $visitorCount) }}</p>
            </div>
        </div>
    </footer>

</body>
</html>
