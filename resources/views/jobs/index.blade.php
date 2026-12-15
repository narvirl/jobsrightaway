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
    $activeCount = collect(['location', 'type', 'mode', 'level', 'category', 'skills', 'posted', 'salary', 'india', 'company'])
        ->sum(fn ($key) => count(array_filter((array) ($filters[$key] ?? []))));
@endphp

<x-layout :canonical="$seo['canonical']" :robots="$seo['robots']" :title="$pageTitle" :description="'Browse '.number_format($jobs->total()).' '.$descriptionSubject.', refreshed daily. Filter by location, job type, work mode, experience and skills.'">
    <form id="job-filters" action="{{ route('jobs.index') }}" method="GET" data-autosubmit>
        {{-- Search band --}}
        <section class="relative overflow-hidden bg-ink-950 pt-10 pb-20 text-white">
            <div class="bg-grid absolute inset-0"></div>
            <div class="absolute -top-32 right-0 size-96 rounded-full bg-brand-600/40 blur-[110px]"></div>
            <div class="container-page relative">
                <h1 class="text-4xl font-extrabold sm:text-5xl">{{ $headingText }}</h1>
                <p class="mt-2 text-white/60">{{ number_format($jobs->total()) }} open roles match your search</p>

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

        <div class="container-page relative z-10 -mt-10 grid gap-6 lg:grid-cols-12">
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
                                            <span class="block text-[10px] font-medium opacity-70">{{ number_format($facets['work_mode'][$mode->value] ?? 0) }}</span>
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
                                    <span class="text-xs text-ink-400">{{ number_format($facets['job_type'][$type->value] ?? 0) }}</span>
                                </label>
                            @endforeach
                        </fieldset>

                        <fieldset>
                            <legend class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Experience</legend>
                            @foreach (ExperienceLevel::cases() as $level)
                                <label class="filter-option">
                                    <span class="flex items-center gap-2.5"><input type="checkbox" name="level[]" value="{{ $level->value }}" @checked(in_array($level->value, $selected('level')))> {{ $level->label() }}</span>
                                    <span class="text-xs text-ink-400">{{ number_format($facets['experience_level'][$level->value] ?? 0) }}</span>
                                </label>
                            @endforeach
                        </fieldset>

                        <fieldset>
                            <legend class="mb-2 text-xs font-bold tracking-wider text-ink-400 uppercase">Category</legend>
                            <select name="category" class="field-select !py-2.5">
                                <option value="">All categories</option>
                                @foreach (JobCategory::cases() as $category)
                                    @continue(empty($facets['category'][$category->value]))
                                    <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ $category->label() }} ({{ number_format($facets['category'][$category->value]) }})</option>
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
                            <select name="posted" class="field-select !py-2.5">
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
                            <select name="sort" class="appearance-none cursor-pointer rounded-full border border-ink-100 bg-ink-50 py-2 pr-8 pl-3 text-sm font-medium text-ink-800 outline-none focus:border-brand-500" style="background-image:url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%236b7280'%3E%3Cpath fill-rule='evenodd' d='M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06z' clip-rule='evenodd'/%3E%3C/svg%3E\");background-repeat:no-repeat;background-position:right 0.5rem center;background-size:1rem">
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
                                <a href="{{ request()->fullUrlWithoutQuery([$key, 'page']) }}" class="chip-brand hover:bg-brand-100">{{ $filters[$key] }} ✕</a>
                            @endif
                        @endforeach
                        @foreach (['type' => JobType::class, 'mode' => WorkMode::class, 'level' => ExperienceLevel::class] as $key => $enum)
                            @foreach ($selected($key) as $value)
                                <a href="{{ route('jobs.index', array_merge(request()->except('page'), [$key => array_values(array_diff($selected($key), [$value]))])) }}" class="chip-brand hover:bg-brand-100">{{ $enum::from($value)->label() }} ✕</a>
                            @endforeach
                        @endforeach
                        @foreach ($selected('skills') as $value)
                            <a href="{{ route('jobs.index', array_merge(request()->except('page'), ['skills' => array_values(array_diff($selected('skills'), [$value]))])) }}" class="chip-brand hover:bg-brand-100">#{{ collect($skills)->firstWhere('slug', $value)?->name ?? $value }} ✕</a>
                        @endforeach
                    </div>
                @endif

                <div class="grid gap-4">
                    @forelse ($jobs as $job)
                        <x-job-card :job="$job" @class(['animate-rise' => $loop->index >= 2]) style="animation-delay: {{ min($loop->index, 8) * 40 }}ms" />
                        @if ($loop->iteration % config('ads.in_feed_every') === 0 && ! $loop->last)
                            <x-ad-slot placement="in-feed" />
                        @endif
                    @empty
                        <div class="card px-6 py-16 text-center">
                            <p class="text-5xl">🔭</p>
                            <h2 class="mt-4 text-2xl font-bold">No jobs match… yet</h2>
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
</x-layout>
