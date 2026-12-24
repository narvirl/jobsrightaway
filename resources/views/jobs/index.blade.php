@php
    use App\Enums\ExperienceLevel;
    use App\Enums\JobCategory;
    use App\Enums\JobType;
    use App\Enums\WorkMode;

    $selected = fn (string $key) => (array) ($filters[$key] ?? []);
    $heading = collect([
        $filters['q'] ?? null,
        count($selected('skills')) === 1 ? (\App\Models\Skill::where('slug', $selected('skills')[0])->value('name') ?? \Illuminate\Support\Str::headline($selected('skills')[0])) : null,
        isset($filters['category']) ? JobCategory::from($filters['category'])->label() : null,
        count($selected('mode')) === 1 ? WorkMode::from($selected('mode')[0])->label() : null,
        count($selected('type')) === 1 ? JobType::from($selected('type')[0])->label() : null,
        ! empty($filters['india']) ? 'India' : null,
        $filters['company'] ?? null,
    ])->filter()->implode(' · ') ?: 'All jobs';
    $headingText = match ($heading) {
        'All jobs' => 'Latest tech jobs',
        'India' => 'Tech jobs in India',
        default => $heading.' jobs',
    };
    $descriptionSubject = match ($heading) {
        'All jobs' => 'tech jobs in India and remote',
        'India' => 'tech jobs in India',
        default => $headingText,
    };
    $pageTitle = $heading === 'All jobs' ? 'Latest tech jobs in India and remote' : $headingText;
    if (! empty($filters['company']) && $heading === $filters['company']) {
        $headingText = 'Jobs at '.$filters['company'];
        $pageTitle = $headingText;
        $descriptionSubject = 'open jobs at '.$filters['company'];
    }
    $landingFaqs = [];
    $metaDescription = 'Browse '.number_format($jobs->total()).' '.$descriptionSubject.', refreshed daily. Filter by location, job type, work mode, experience and skills.';
    if ($landing) {
        $stats = $landing['stats'];
        $phrase = $landing['phrase'];
        $headingText = $landing['h1'];
        $pageTitle = $landing['title'];
        $listOf = fn (array $items) => \Illuminate\Support\Arr::join($items, ', ', ' and ');
        $metaDescription = number_format($stats['jobs']).' live '.$phrase.' from '.number_format($stats['companies']).' '.\Illuminate\Support\Str::plural('company', $stats['companies']).', updated daily. Free to search, filter and apply on the employer’s site.';
        $landingIntro = $stats['jobs'] > 0
            ? number_format($stats['jobs']).' '.$phrase.' are open right now at '.number_format($stats['companies']).' '.\Illuminate\Support\Str::plural('company', $stats['companies']).'. We collect them every day from company career pages and job boards, so the list stays fresh.'
            : 'No '.$phrase.' are open right now. New roles land every morning, so set up a free alert and we will email you when one appears.';

        $landingFaqs[] = ['question' => 'How many '.$phrase.' are open right now?', 'answer' => $stats['jobs'] > 0
            ? number_format($stats['jobs']).' '.$phrase.' are live on '.config('seo.name').' right now, from '.number_format($stats['companies']).' '.\Illuminate\Support\Str::plural('company', $stats['companies']).'.'
                .($stats['newest'] ? ' The newest was posted on '.\Illuminate\Support\Carbon::parse($stats['newest'])->format('j F Y').'.' : '')
                .' The list is refreshed every day and closed roles are removed.'
            : 'None at the moment. The list is refreshed every day, and a free job alert will email you when new '.$phrase.' are posted.'];
        if ($stats['top_companies'] !== []) {
            $landingFaqs[] = ['question' => 'Which companies are hiring for '.$phrase.'?', 'answer' => 'Companies with the most open '.$phrase.' on '.config('seo.name').' right now include '.$listOf($stats['top_companies']).'.'];
        }
        $remoteOnly = in_array('remote', (array) ($landing['filters']['mode'] ?? []), true);
        $remoteSentence = match (true) {
            $remoteOnly || $stats['remote'] === 0 => '',
            $stats['remote'] === $stats['jobs'] => 'All of them are remote.',
            default => number_format($stats['remote']).' of the '.number_format($stats['jobs']).' are remote.',
        };
        if ($stats['top_locations'] !== [] || $remoteSentence !== '') {
            $landingFaqs[] = ['question' => 'Where are these jobs based?', 'answer' => trim(
                ($stats['top_locations'] !== [] ? 'The most common locations are '.$listOf($stats['top_locations']).'. ' : '').$remoteSentence
            )];
        }
        $landingFaqs[] = ['question' => 'How do I apply for these jobs?', 'answer' => 'Open a job and press Apply. You finish the application on the employer’s own site or the job board where it was first posted. Searching and applying through '.config('seo.name').' is free, and we never charge candidates.'];
        $landingFaqs[] = ['question' => 'Can I get new '.$phrase.' by email?', 'answer' => 'Yes. Set up a free job alert with your skills and choose daily or weekly emails. You can stop them with one click.'];
    }
    if ($jobs->currentPage() > 1) {
        $pageTitle = 'Page '.$jobs->currentPage().': '.$pageTitle;
        $metaDescription = 'Page '.$jobs->currentPage().' of '.$jobs->lastPage().'. '.$metaDescription;
    }
    $activeCount = collect(['location', 'type', 'mode', 'level', 'category', 'skills', 'posted', 'salary', 'india', 'company'])
        ->sum(fn ($key) => count(array_filter((array) ($filters[$key] ?? []))));
    // The counts cover every live job, so they only fit while no search or filter is on.
    $showCounts = $activeCount === 0 && empty($filters['q']);
@endphp

<x-layout :canonical="$seo['canonical']" :robots="$seo['robots']" :title="$pageTitle" :description="$metaDescription">
    @if ($landing)
        <x-slot:head>
            @php
            $landingUrl = route('landing', $landing['slug']);
            $landingSchema = json_encode([
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'CollectionPage',
                        '@id' => $landingUrl.'#page',
                        'url' => $landingUrl,
                        'name' => $landing['h1'],
                        'description' => $metaDescription,
                        'isPartOf' => ['@id' => route('home').'#website'],
                        'mainEntity' => [
                            '@type' => 'ItemList',
                            'numberOfItems' => $jobs->total(),
                            'itemListElement' => collect($jobs->items())->values()->map(fn ($job, $index) => [
                                '@type' => 'ListItem',
                                'position' => ($jobs->firstItem() ?? 1) + $index,
                                'url' => route('jobs.show', $job),
                                'name' => $job->title.' at '.$job->company,
                            ])->all(),
                        ],
                    ],
                    [
                        '@type' => 'FAQPage',
                        '@id' => $landingUrl.'#faq',
                        'mainEntity' => collect($landingFaqs)->map(fn (array $faq) => ['@type' => 'Question', 'name' => $faq['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']]])->all(),
                    ],
                    [
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Jobs', 'item' => route('jobs.index')],
                            ['@type' => 'ListItem', 'position' => 3, 'name' => $landing['h1']],
                        ],
                    ],
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
            @endphp
            <script type="application/ld+json">{!! $landingSchema !!}</script>
        </x-slot:head>
    @endif
    <form id="job-filters" action="{{ route('jobs.index') }}" method="GET" data-autosubmit data-default-sort="{{ $defaultSort }}">
        {{-- Search band --}}
        <section class="relative overflow-hidden bg-ink-950 pt-10 pb-20 text-white">
            <div class="bg-grid absolute inset-0"></div>
            <div class="absolute -top-32 right-0 size-96 rounded-full bg-brand-600/40 blur-[110px]"></div>
            <div class="container-page relative">
                <h1 class="text-4xl font-extrabold sm:text-5xl">{{ $headingText }}</h1>
                @if ($landing)
                    <p class="mt-3 max-w-3xl text-white/70">{{ $landingIntro }}</p>
                @else
                    <p class="mt-2 text-white/60">{{ number_format($jobs->total()) }} open roles match your search</p>
                @endif

                <div class="mt-7 flex flex-col gap-2 rounded-3xl border border-white/10 bg-white/10 p-2 backdrop-blur-xl sm:flex-row sm:rounded-full">
                    <div class="relative min-w-0 flex-1">
                        <label class="flex min-w-0 items-center gap-3 rounded-full bg-white px-5 text-ink-900">
                            <svg class="size-5 shrink-0 text-ink-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <span class="sr-only">Keywords</span>
                            <input id="search-q" name="q" type="text" value="{{ $filters['q'] ?? '' }}" placeholder="Job title, skill or company" class="w-full min-w-0 bg-transparent py-3.5 text-sm outline-none" autocomplete="off">
                        </label>
                        <ul id="search-q-suggestions" class="absolute top-full left-0 right-0 z-50 mt-2 hidden overflow-hidden rounded-2xl border border-ink-100 bg-white shadow-lg"></ul>
                    </div>
                    <div class="relative sm:w-60 sm:shrink-0">
                        <label class="flex min-w-0 items-center gap-3 rounded-full bg-white px-5 text-ink-900">
                            <svg class="size-5 shrink-0 text-ink-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            <span class="sr-only">Location</span>
                            <input id="search-location" name="location" type="text" value="{{ $filters['location'] ?? '' }}" placeholder='City or "remote"' class="w-full min-w-0 bg-transparent py-3.5 text-sm outline-none" autocomplete="off">
                        </label>
                        <ul id="search-location-suggestions" class="absolute top-full left-0 right-0 z-50 mt-2 hidden overflow-hidden rounded-2xl border border-ink-100 bg-white shadow-lg"></ul>
                    </div>
                    <button class="btn-lime px-7 py-3.5">Search</button>
                </div>
            </div>
        </section>

        <div class="container-page relative z-10 -mt-10 has-[#filters-panel:not(.hidden)]:z-50 grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Filters --}}
            <aside id="filters-panel" class="fixed inset-0 z-50 hidden overflow-y-auto bg-ink-950/50 backdrop-blur-sm lg:static lg:z-auto lg:col-span-3 lg:block lg:overflow-visible lg:bg-transparent lg:backdrop-blur-none" aria-label="Filters">
                <div class="ml-auto min-h-full w-[88%] max-w-sm bg-white p-5 lg:rounded-card lg:border lg:border-ink-100 lg:shadow-soft lg:sticky lg:top-24 lg:min-h-0 lg:w-auto lg:max-w-none">
                    <div class="mb-4 flex items-center justify-between">
                        <p class="font-display text-lg font-bold">Filters @if ($activeCount)<span class="chip-brand ml-1">{{ $activeCount }}</span>@endif</p>
                        <div class="flex items-center gap-3">
                            @if ($activeCount)
                                <a href="{{ route('jobs.index', array_filter(['q' => $filters['q'] ?? null])) }}" class="text-xs font-semibold text-brand-600 hover:underline">Clear all</a>
                            @endif
                            <button type="button" data-toggle="#filters-panel" class="grid size-8 place-items-center rounded-full hover:bg-ink-50 lg:hidden" aria-label="Close filters">✕</button>
                        </div>
                    </div>

                    <div class="space-y-6 divide-ink-100">
                        <fieldset>
                            <legend class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Work mode</legend>
                            <div class="grid grid-cols-3 gap-1.5">
                                @foreach (WorkMode::cases() as $mode)
                                    <label class="cursor-pointer">
                                        <input type="checkbox" name="mode[]" value="{{ $mode->value }}" class="peer sr-only" @checked(in_array($mode->value, $selected('mode')))>
                                        <span class="block rounded-xl border border-ink-100 px-2 py-2 text-center text-xs font-semibold text-ink-600 transition peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 hover:border-ink-200">
                                            {{ $mode->label() }}
                                            @if ($showCounts)<span class="block text-[10px] font-medium opacity-80">{{ number_format($facets['work_mode'][$mode->value] ?? 0) }}</span>@endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Job type</legend>
                            @foreach (JobType::cases() as $type)
                                <label class="filter-option">
                                    <span class="flex items-center gap-2.5"><input type="checkbox" name="type[]" value="{{ $type->value }}" @checked(in_array($type->value, $selected('type')))> {{ $type->label() }}</span>
                                    @if ($showCounts)<span class="text-xs text-ink-400">{{ number_format($facets['job_type'][$type->value] ?? 0) }}</span>@endif
                                </label>
                            @endforeach
                        </fieldset>

                        <fieldset>
                            <legend class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Experience</legend>
                            @foreach (ExperienceLevel::cases() as $level)
                                <label class="filter-option">
                                    <span class="flex items-center gap-2.5"><input type="checkbox" name="level[]" value="{{ $level->value }}" @checked(in_array($level->value, $selected('level')))> {{ $level->label() }}</span>
                                    @if ($showCounts)<span class="text-xs text-ink-400">{{ number_format($facets['experience_level'][$level->value] ?? 0) }}</span>@endif
                                </label>
                            @endforeach
                        </fieldset>

                        <fieldset>
                            <legend class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Category</legend>
                            <select name="category" aria-label="Category" class="field-select !py-2.5">
                                <option value="">All categories</option>
                                @foreach (JobCategory::cases() as $category)
                                    @continue(empty($facets['category'][$category->value]))
                                    <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ $category->label() }}{{ $showCounts ? ' ('.number_format($facets['category'][$category->value]).')' : '' }}</option>
                                @endforeach
                            </select>
                        </fieldset>

                        <fieldset>
                            <legend class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Skills</legend>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($skills as $skill)
                                    <label class="cursor-pointer">
                                        <input type="checkbox" name="skills[]" value="{{ $skill->slug }}" class="peer sr-only" @checked(in_array($skill->slug, $selected('skills')))>
                                        <span class="inline-block rounded-full border border-ink-100 px-2.5 py-1 text-xs font-medium text-ink-600 transition peer-checked:border-ink-900 peer-checked:bg-ink-900 peer-checked:text-lime-accent peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400 hover:border-ink-300">{{ $skill->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset>
                            <legend class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Date posted</legend>
                            <select name="posted" aria-label="Date posted" class="field-select !py-2.5">
                                <option value="">Any time</option>
                                @foreach ([1 => 'Last 24 hours', 3 => 'Last 3 days', 7 => 'Last 7 days', 14 => 'Last 14 days', 30 => 'Last 30 days'] as $days => $label)
                                    <option value="{{ $days }}" @selected((int) ($filters['posted'] ?? 0) === $days)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </fieldset>

                        <label class="filter-option !px-0">
                            <span class="flex items-center gap-2.5"><input type="checkbox" name="india" value="1" @checked(! empty($filters['india']))> Jobs in India only</span>
                        </label>

                        <label class="filter-option !px-0">
                            <span class="flex items-center gap-2.5"><input type="checkbox" name="salary" value="1" @checked(! empty($filters['salary']))> Salary disclosed only</span>
                        </label>

                        @if (! empty($filters['company']))
                            <input type="hidden" name="company" value="{{ $filters['company'] }}">
                        @endif
                    </div>

                    <button type="submit" class="btn-primary mt-6 w-full lg:hidden">Show {{ number_format($jobs->total()) }} jobs</button>
                </div>
            </aside>

            {{-- Results --}}
            <section class="lg:col-span-6 xl:col-span-6" aria-label="Results">
                <div class="card mb-4 flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                    <p class="text-sm text-ink-500"><strong class="text-ink-900">{{ number_format($jobs->total()) }}</strong> jobs</p>
                    <div class="flex items-center gap-2">
                        <button type="button" data-toggle="#filters-panel" class="btn-ghost !py-2 lg:hidden">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
                            Filters @if ($activeCount)({{ $activeCount }})@endif
                        </button>
                        <label class="flex items-center gap-2 text-sm text-ink-500">
                            <span class="hidden sm:inline">Sort</span>
                            <select name="sort" aria-label="Sort jobs" class="sort-select">
                                <option value="recommended" @selected($sort === 'recommended')>Recommended</option>
                                <option value="newest" @selected($sort === 'newest')>Newest</option>
                                <option value="relevant" @selected($sort === 'relevant')>Most relevant</option>
                                <option value="popular" @selected($sort === 'popular')>Most viewed</option>
                            </select>
                        </label>
                    </div>
                </div>

                @if ($activeCount)
                    <div class="mb-4 flex flex-wrap gap-2">
                        @foreach (['location', 'company'] as $key)
                            @if (! empty($filters[$key]))
                                <a href="{{ route('jobs.index', \Illuminate\Support\Arr::except($filters, [$key, 'page'])) }}" class="chip-brand hover:bg-brand-100">{{ $filters[$key] }} ✕</a>
                            @endif
                        @endforeach
                        @foreach (['type' => JobType::class, 'mode' => WorkMode::class, 'level' => ExperienceLevel::class] as $key => $enum)
                            @foreach ($selected($key) as $value)
                                <a href="{{ route('jobs.index', array_merge(\Illuminate\Support\Arr::except($filters, ['page']), [$key => array_values(array_diff($selected($key), [$value]))])) }}" class="chip-brand hover:bg-brand-100">{{ $enum::from($value)->label() }} ✕</a>
                            @endforeach
                        @endforeach
                        @foreach ($selected('skills') as $value)
                            <a href="{{ route('jobs.index', array_merge(\Illuminate\Support\Arr::except($filters, ['page']), ['skills' => array_values(array_diff($selected('skills'), [$value]))])) }}" class="chip-brand hover:bg-brand-100">#{{ collect($skills)->firstWhere('slug', $value)?->name ?? $value }} ✕</a>
                        @endforeach
                    </div>
                @endif

                <x-ad-slot placement="leaderboard" class="mb-4" />

                <div class="grid grid-cols-1 gap-4">
                    @forelse ($jobs as $job)
                        <x-job-card :job="$job" @class(['animate-rise' => $loop->index >= 2]) style="animation-delay: {{ min($loop->index, 8) * 40 }}ms" />
                        @if ($loop->iteration % config('ads.in_feed_every') === 0 && ! $loop->last)
                            <x-ad-slot placement="in-feed" />
                        @endif
                    @empty
                        <div class="card px-6 py-16 text-center">
                            <p class="text-5xl">🔭</p>
                            <h2 class="mt-4 text-2xl font-bold">No jobs match… yet</h2>
                            @if ($spelling)
                                <p class="mt-3 text-ink-700">Did you mean <a href="{{ route('jobs.index', [...\Illuminate\Support\Arr::except($filters, ['page']), 'q' => $spelling]) }}" class="font-semibold text-brand-700 underline">{{ $spelling }}</a>?</p>
                            @endif
                            <p class="mx-auto mt-2 max-w-sm text-ink-500">Try fewer filters or a broader keyword. New roles land every morning.</p>
                            <div class="mt-6 flex justify-center gap-3">
                                <a href="{{ route('jobs.index') }}" class="btn-dark">Clear filters</a>
                                <a href="{{ route('profile.step', 1) }}" class="btn-ghost">Get alerts instead</a>
                            </div>
                        </div>
                    @endforelse
                </div>

                {{ $jobs->links('partials.pagination') }}
            </section>

            {{-- Right rail --}}
            <aside class="hidden space-y-6 lg:col-span-3 lg:block">
                <div class="lg:sticky lg:top-24 space-y-6">
                    <x-sponsored-jobs :keywords="$filters['q'] ?? null" :location="$filters['location'] ?? null" />
                    <x-careerjet-jobs :keywords="$filters['q'] ?? null" :location="$filters['location'] ?? null" />
                    <x-ad-slot placement="sidebar" />
                    <div class="rounded-card bg-ink-900 p-6 text-white">
                        <p class="font-display text-lg font-bold">Never miss a match</p>
                        <p class="mt-2 text-sm text-white/60">Get jobs like these in your inbox.</p>
                        <a href="{{ route('profile.step', 1) }}" class="btn-lime mt-4 w-full">Create alert</a>
                    </div>
                </div>
            </aside>
        </div>
    </form>

    @if ($landing)
        <div class="container-page mt-16 grid grid-cols-1 gap-10 lg:grid-cols-12">
            <section class="lg:col-span-8" aria-labelledby="landing-faq">
                <h2 id="landing-faq" class="text-2xl font-extrabold">{{ ucfirst($landing['phrase']) }}: common questions</h2>
                <div class="mt-6 space-y-6">
                    @foreach ($landingFaqs as $faq)
                        <div>
                            <h3 class="font-display text-lg font-bold">{{ $faq['question'] }}</h3>
                            <p class="mt-2 leading-7 text-ink-600">{{ $faq['answer'] }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="mt-6 text-sm text-ink-600">More answers in our <a href="{{ route('help.index') }}" class="font-semibold text-brand-700 hover:text-brand-600">job search help guides</a>.</p>
            </section>
            @if ($landing['related'] !== [])
                <nav class="lg:col-span-4" aria-labelledby="landing-related">
                    <h2 id="landing-related" class="text-lg font-bold">Related searches</h2>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach ($landing['related'] as $related)
                            <li><a href="{{ route('landing', $related['slug']) }}" class="font-semibold text-brand-700 hover:text-brand-600">{{ $related['h1'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
    @endif
</x-layout>
