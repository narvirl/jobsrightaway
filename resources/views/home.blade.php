<x-layout :canonical="route('home')" title="Tech jobs in India and remote, updated daily" description="Search fresh tech jobs in India and remote roles worldwide from hundreds of company career pages, updated daily. Free job alerts, no fees for job seekers.">
    <x-slot:head>
        @php
        $homeSchema = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => route('home').'#page',
                    'url' => route('home'),
                    'name' => 'Tech jobs in India and remote, updated daily',
                    'isPartOf' => ['@id' => route('home').'#website'],
                    'about' => ['@id' => route('home').'#organization'],
                    'mainEntity' => ['@id' => route('home').'#latest-jobs'],
                ],
                [
                    '@type' => 'ItemList',
                    '@id' => route('home').'#latest-jobs',
                    'name' => 'Latest jobs',
                    'numberOfItems' => $latest->count(),
                    'itemListElement' => $latest->values()->map(fn ($job, int $index) => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'url' => route('jobs.show', $job),
                        'name' => $job->title.' at '.$job->company,
                    ])->all(),
                ],
                [
                    '@type' => 'FAQPage',
                    '@id' => route('home').'#faq',
                    'mainEntity' => collect($questions)->map(fn (array $article) => [
                        '@type' => 'Question',
                        'name' => $article['question'],
                        'url' => route('help.show', $article['slug']),
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $article['answer']],
                    ])->all(),
                ],
                [
                    '@type' => 'Service',
                    '@id' => route('home').'#job-search',
                    'name' => 'Free job search and job alerts',
                    'serviceType' => 'Job search',
                    'description' => 'Search tech and professional jobs collected daily from company career pages and job boards, and get free daily or weekly job alert emails matched to your skills.',
                    'provider' => ['@id' => route('home').'#organization'],
                    'areaServed' => 'Worldwide',
                    'url' => route('jobs.index'),
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        @endphp
        <script type="application/ld+json">{!! $homeSchema !!}</script>
    </x-slot:head>
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-ink-950 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="absolute -top-40 sm:animate-float -left-32 size-[34rem] rounded-full bg-brand-600/40 blur-[120px]"></div>
        <div class="absolute -right-24 sm:animate-float bottom-[-12rem] size-[30rem] rounded-full bg-lime-accent/20 blur-[120px] [animation-delay:-4s]"></div>

        <div class="container-page relative grid grid-cols-1 items-center gap-14 pt-16 pb-24 lg:grid-cols-12 lg:pt-24 lg:pb-32">
            <div class="lg:col-span-7">
                <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-white/80 backdrop-blur">
                    <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-lime-accent opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-lime-accent"></span></span>
                    {{ number_format($stats['jobs']) }} live jobs · refreshed daily
                </p>
                <h1 class="mt-6 text-5xl leading-[1.02] font-extrabold sm:text-6xl lg:text-7xl">
                    Find tech jobs that feel <span class="text-gradient">right away.</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-white/65">
                    One search for tech jobs in India and remote roles worldwide, across hundreds of company career pages and job boards. Filter by skill, location and job type, and land on the roles that fit you.
                </p>

                <form action="{{ route('jobs.index') }}" method="GET" role="search" class="mt-9 flex flex-col gap-2 rounded-3xl border border-white/10 bg-white/10 p-2 shadow-2xl backdrop-blur-xl sm:flex-row sm:rounded-full">
                    <label class="flex min-w-0 flex-1 items-center gap-3 rounded-full bg-white px-5 text-ink-900">
                        <svg class="size-5 shrink-0 text-ink-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                        <span class="sr-only">Job title, skill or company</span>
                        <input name="q" type="search" placeholder="Job title, skill or company" class="w-full min-w-0 bg-transparent py-3.5 text-sm outline-none placeholder:text-ink-400" list="skill-suggestions">
                    </label>
                    <label class="flex min-w-0 items-center gap-3 rounded-full bg-white px-5 text-ink-900 sm:w-56 sm:shrink-0">
                        <svg class="size-5 shrink-0 text-ink-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <span class="sr-only">Location</span>
                        <input name="location" type="text" placeholder="City or “remote”" class="w-full min-w-0 bg-transparent py-3.5 text-sm outline-none placeholder:text-ink-400" list="location-suggestions">
                    </label>
                    <button class="btn-lime px-7 py-3.5 text-base">Search jobs</button>
                </form>
                <datalist id="skill-suggestions">@foreach ($skills as $skill)<option value="{{ $skill->name }}">@endforeach</datalist>
                <datalist id="location-suggestions"><option value="Remote">@foreach ($locations as $location => $count)<option value="{{ $location }}">@endforeach</datalist>

                <div class="mt-6 flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-white/50">Trending:</span>
                    @foreach (collect($skills)->take(6) as $skill)
                        <a href="{{ app(\App\Services\LandingPages::class)->url(['skills' => [$skill->slug]]) }}" class="rounded-full border border-white/15 px-3 py-1 text-white/80 transition hover:border-lime-accent hover:text-lime-accent">{{ $skill->name }}</a>
                    @endforeach
                </div>
            </div>

            {{-- Floating stack of real, fresh listings --}}
            <div class="relative hidden h-[26rem] lg:col-span-5 lg:block" aria-hidden="true">
                @foreach ($heroJobs as $index => $job)
                    <div @class([
                        'animate-float absolute w-80 rounded-3xl border border-white/10 bg-white/95 p-5 text-ink-900 shadow-2xl',
                        'top-0 right-6 rotate-3' => $index === 0,
                        'top-36 left-0 -rotate-3 [animation-delay:-3s]' => $index === 1,
                        'right-0 bottom-0 rotate-1 [animation-delay:-6s]' => $index === 2,
                    ])>
                        <div class="flex items-center gap-3">
                            <x-company-logo :job="$job" size="sm" />
                            <div class="min-w-0">
                                <p class="truncate font-display font-bold">{{ $job->title }}</p>
                                <p class="truncate text-xs text-ink-500">{{ $job->company }}</p>
                            </div>
                        </div>
                        <div class="mt-4 flex gap-1.5">
                            <span class="chip-brand">{{ $job->work_mode->label() }}</span>
                            <span class="chip">{{ $job->job_type->label() }}</span>
                            <span class="chip-lime ml-auto">{{ $job->posted_at?->diffForHumans(short: true) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Stats --}}
    <section class="container-page relative z-10 -mt-12">
        <dl class="grid grid-cols-2 overflow-hidden rounded-3xl border border-ink-100 bg-white shadow-lift md:grid-cols-4">
            @foreach ([['Live jobs', $stats['jobs']], ['Hiring companies', $stats['companies']], ['Remote roles', $stats['remote']], ['Posted in 24h', $stats['today']]] as [$label, $value])
                <div class="border-ink-100 p-6 text-center not-last:border-r max-md:[&:nth-child(2)]:border-r-0 max-md:[&:nth-child(-n+2)]:border-b">
                    <dt class="text-xs font-semibold tracking-wide text-ink-400 uppercase">{{ $label }}</dt>
                    <dd class="mt-1 font-display text-3xl font-extrabold text-ink-900" data-count="{{ $value }}">{{ number_format($value) }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <div class="container-page mt-12">
        <x-ad-slot placement="leaderboard" />
    </div>

    {{-- Picked for you (authenticated users with a profile) --}}
    @auth
        @if ($pickedForYou)
            @php
                $authProfile = auth()->user()->profile;
                $profileFirstName = $authProfile?->firstName();
                $profileSkillList = collect((array) ($authProfile->skills ?? []))->filter();
                $skillSlugs = $profileSkillList->map(fn ($s) => \Illuminate\Support\Str::slug($s))->take(3)->all();
                $skillLabel = $profileSkillList->take(5)->implode(', ') . ($profileSkillList->count() > 5 ? ' & more' : '');
            @endphp
            <section class="container-page mt-16">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow">Curated for you</p>
                        <h2 class="mt-2 text-3xl font-extrabold sm:text-4xl">
                            Picked for {{ $profileFirstName ?: 'you' }}
                        </h2>
                        <p class="mt-2 max-w-2xl text-ink-500">Based on your skills: {{ $skillLabel }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <a href="{{ app(\App\Services\LandingPages::class)->url(['skills' => $skillSlugs]) }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">See all matching →</a>
                        <a href="{{ route('account.profile') }}#alerts" class="text-sm font-medium text-ink-400 hover:text-ink-700">Refine skills</a>
                    </div>
                </div>
                <div class="mt-8 grid grid-cols-1 gap-4 lg:grid-cols-2">
                    @foreach ($pickedForYou as $job)
                        <x-job-card :job="$job" />
                    @endforeach
                </div>
            </section>
        @endif
    @endauth

    {{-- Top picks for experienced professionals --}}
    <section class="container-page mt-16">
        <p class="eyebrow">Top picks for experienced professionals</p>
        <h2 class="mt-2 text-3xl font-extrabold sm:text-4xl">Back to work, a level up</h2>
        <p class="mt-2 max-w-2xl text-ink-500">Recently laid off? Start with the roles companies are hiring experienced people for right now.</p>
        <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($topPicks as $pick)
                <a href="{{ $pick['url'] }}" class="card group flex flex-col gap-2 p-5 transition hover:-translate-y-0.5 hover:border-brand-500 hover:shadow-lift">
                    <span class="text-3xl transition group-hover:scale-110">{{ $pick['icon'] }}</span>
                    <span class="font-display text-lg font-bold text-ink-900">{{ $pick['label'] }}</span>
                    <span class="text-sm text-ink-400">{{ number_format($pick['total']) }} open roles</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Categories --}}
    <section id="categories" class="container-page mt-16 scroll-mt-24">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Browse by category</p>
                <h2 class="mt-2 text-3xl font-extrabold sm:text-4xl">Where do you fit in?</h2>
            </div>
            <a href="{{ route('jobs.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">See all jobs →</a>
        </div>
        <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
            @foreach ($categories as $index => $item)
                <a href="{{ app(\App\Services\LandingPages::class)->url(['category' => $item['category']->value]) }}" @class([
                    'group relative overflow-hidden rounded-3xl border p-6 transition duration-300 hover:-translate-y-1 hover:shadow-lift',
                    'bg-ink-900 border-ink-900 text-white md:col-span-2 md:row-span-2 flex flex-col justify-end min-h-56' => $index === 0,
                    'bg-lime-accent border-lime-accent text-ink-900' => $index === 1,
                    'bg-white border-ink-100' => $index > 1,
                ])>
                    <span class="text-3xl transition duration-300 group-hover:scale-125 inline-block {{ $index === 0 ? 'text-5xl' : '' }}">{{ $item['category']->icon() }}</span>
                    <p @class(['mt-4 font-display font-bold', 'text-3xl' => $index === 0, 'text-lg' => $index > 0])>{{ $item['category']->label() }}</p>
                    <p @class(['mt-1 text-sm', 'text-white/60' => $index === 0, 'text-ink-700' => $index === 1, 'text-ink-400' => $index > 1])>{{ number_format($item['total']) }} open roles</p>
                    <span class="absolute top-5 right-5 grid size-9 place-items-center rounded-full bg-current/10 opacity-0 transition group-hover:opacity-100">→</span>
                </a>
            @endforeach
        </div>
    </section>

    @if ($places !== [])
        {{-- Country and city pages --}}
        <section class="container-page mt-16" aria-labelledby="jobs-by-country">
            <h2 id="jobs-by-country" class="text-3xl font-extrabold sm:text-4xl">Jobs by country</h2>
            <ul class="mt-6 flex flex-wrap gap-2">
                @foreach ($places as $place)
                    <li>
                        <a href="{{ route('landing', $place['slug']) }}" class="inline-flex items-center gap-2 rounded-full border border-ink-100 bg-white px-4 py-2 text-sm font-semibold text-ink-800 transition hover:border-brand-500 hover:text-brand-700">
                            Jobs in {{ $place['name'] }} <span class="text-xs font-medium text-ink-400">{{ number_format($place['jobs']) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Employers --}}
    <section class="container-page mt-16">
        <div class="relative overflow-hidden rounded-[2rem] bg-brand-600 px-6 py-10 text-white sm:px-12">
            <div class="bg-grid absolute inset-0 opacity-30"></div>
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-sm font-bold tracking-widest text-lime-accent uppercase">Hiring?</p>
                    <h2 class="mt-2 max-w-xl text-3xl font-extrabold sm:text-4xl">Post your job free and meet experienced people ready to start.</h2>
                    <p class="mt-2 max-w-xl text-white/75">No fees for employers. No fees for candidates. Always.</p>
                </div>
                <a href="{{ route('employer.create') }}" class="btn-lime shrink-0">Post a job, it’s free →</a>
            </div>
        </div>
    </section>

    {{-- Latest jobs + sidebar --}}
    <section class="container-page mt-20 grid grid-cols-1 gap-8 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <p class="eyebrow">Just posted</p>
            <h2 class="mt-2 text-3xl font-extrabold sm:text-4xl">Fresh off the boards</h2>
            <div class="mt-8 grid grid-cols-1 gap-4">
                @foreach ($latest as $job)
                    <x-job-card :job="$job" />
                    @if ($loop->iteration === 4)
                        <x-ad-slot placement="in-feed" />
                    @endif
                @endforeach
            </div>
            <a href="{{ route('jobs.index') }}" class="btn-dark mt-8">Browse all {{ number_format($stats['jobs']) }} jobs →</a>
        </div>
        <aside class="space-y-6 lg:col-span-4">
            <div class="card p-6">
                <p class="font-display text-lg font-bold">Hot locations</p>
                <ul class="mt-4 space-y-1">
                    @foreach ($locations as $location => $count)
                        <li>
                            <a href="{{ app(\App\Services\LandingPages::class)->url(['location' => $location]) }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 text-sm text-ink-700 hover:bg-ink-50">
                                <span class="truncate">{{ $location }}</span><span class="text-xs text-ink-400">{{ $count }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <x-sponsored-jobs />
            <x-careerjet-jobs location="United Arab Emirates" />
            <div class="lg:sticky lg:top-24">
                <x-ad-slot placement="sidebar" />
            </div>
        </aside>
    </section>

    {{-- Skills cloud --}}
    <section class="container-page mt-20">
        <div class="relative overflow-hidden rounded-[2rem] bg-brand-600 p-8 text-white sm:p-12">
            <div class="absolute -top-20 -right-20 size-72 rounded-full bg-lime-accent/30 blur-3xl"></div>
            <p class="eyebrow !text-lime-accent">Skills in demand</p>
            <h2 class="mt-2 max-w-xl text-3xl font-extrabold sm:text-4xl">What companies are hiring for this week</h2>
            <div class="relative mt-8 flex flex-wrap gap-2.5">
                @php($max = max(1, collect($skills)->max('total')))
                @foreach ($skills as $skill)
                    <a href="{{ app(\App\Services\LandingPages::class)->url(['skills' => [$skill->slug]]) }}"
                       class="rounded-full border border-white/20 bg-ink-900/30 px-4 py-2 font-medium backdrop-blur transition hover:-translate-y-0.5 hover:bg-white hover:text-brand-700"
                       style="font-size: {{ round(0.8 + ($skill->total / $max) * 0.5, 2) }}rem">
                        {{ $skill->name }} <span class="text-xs opacity-80">{{ $skill->total }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Companies --}}
    <section class="container-page mt-20">
        <p class="eyebrow">Top hiring companies</p>
        <h2 class="mt-2 text-3xl font-extrabold sm:text-4xl">Teams with open doors</h2>
        <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($companies as $company => $count)
                @php($fake = new \App\Models\JobListing(['company' => $company]))
                <a href="{{ app(\App\Services\LandingPages::class)->url(['company' => $company]) }}" class="card flex flex-col items-center gap-3 p-5 text-center transition hover:-translate-y-0.5 hover:shadow-lift">
                    <x-company-logo :job="$fake" />
                    <span class="w-full truncate text-sm font-semibold">{{ $company }}</span>
                    <span class="chip">{{ $count }} jobs</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Alerts CTA --}}
    <section class="container-page mt-20">
        <div class="grid grid-cols-1 items-center gap-8 rounded-[2rem] bg-ink-900 p-8 text-white sm:p-12 lg:grid-cols-2">
            <div>
                <h2 class="text-3xl font-extrabold sm:text-4xl">Let the right jobs <span class="text-lime-accent">find you.</span></h2>
                <p class="mt-4 text-white/60">Build a 60-second profile and we’ll email you new roles that match your skills, daily or weekly. Unsubscribe any time.</p>
            </div>
            <div class="flex lg:justify-end">
                <a href="{{ route('profile.step', 1) }}" class="btn-lime px-8 py-4 text-base">Create my job alerts →</a>
            </div>
        </div>
    </section>

    {{-- Career guides --}}
    <section class="container-page mt-20" aria-labelledby="career-guides">
        <p class="eyebrow">Career guides</p>
        <h2 id="career-guides" class="mt-2 text-3xl font-extrabold sm:text-4xl">Get ready before you apply</h2>
        <div class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($guides as $guide)
                <a href="{{ route('help.show', $guide['slug']) }}" class="card group p-6 transition hover:shadow-lift">
                    <h3 class="font-display text-lg font-bold text-ink-900 group-hover:text-brand-700">{{ $guide['title'] }}</h3>
                    <p class="mt-2 text-sm leading-6 text-ink-600">{{ $guide['description'] }}</p>
                </a>
            @endforeach
        </div>
        <p class="mt-6 text-sm text-ink-600"><a href="{{ route('help.index') }}" class="font-semibold text-brand-700 hover:text-brand-600">All career guides</a>, or see the <a href="{{ route('trends') }}" class="font-semibold text-brand-700 hover:text-brand-600">hiring trends</a> in our own listings.</p>
    </section>

    {{-- Common questions --}}
    <section class="container-page mt-20" id="faq">
        <p class="eyebrow">Common questions</p>
        <h2 class="mt-2 text-3xl font-extrabold sm:text-4xl">Before you start</h2>
        <div class="mt-8 grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($questions as $article)
                <div class="card p-6">
                    <h3 class="font-display text-lg font-bold text-ink-900">{{ $article['question'] }}</h3>
                    <p class="mt-2 text-sm leading-6 text-ink-600">{{ $article['answer'] }}</p>
                    <a href="{{ route('help.show', $article['slug']) }}" class="mt-3 inline-block text-sm font-semibold text-brand-700 hover:text-brand-600">Read more →</a>
                </div>
            @endforeach
        </div>
        <p class="mt-6 text-sm text-ink-600">More answers in our <a href="{{ route('help.index') }}" class="font-semibold text-brand-700 hover:text-brand-600">help guides</a>, or <a href="{{ route('contact') }}" class="font-semibold text-brand-700 hover:text-brand-600">contact us</a>.</p>
    </section>
</x-layout>
