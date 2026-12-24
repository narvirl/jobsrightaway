@php
    $paragraphs = $job->descriptionParagraphs();
    // Pages with only a short teaser from the source stay out of search engines and carry no ads.
    $isDetailed = $job->hasFullDescription();
    $splitAt = min(2, max(1, count($paragraphs) - 1));
@endphp

<x-layout ogType="article" :robots="$isDetailed ? 'index, follow, max-image-preview:large, max-snippet:-1' : 'noindex, follow'" :ads="$isDetailed" :canonical="route('jobs.show', $canonicalJob)" :analytics-events="[['view_job', ['job_slug' => $job->slug, 'company' => $job->company, 'job_source' => $job->source, 'job_category' => $job->category?->value]]]" :title="$job->pageTitle()" :description="$job->title.' at '.$job->company.($job->location ? ' — '.$job->location : '').'. '.$job->excerpt(120)">
    <x-slot:head>
        @php
        $breadcrumbSchema = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Jobs', 'item' => route('jobs.index')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $job->category->label(), 'item' => app(\App\Services\LandingPages::class)->urlForCategory($job->category) ?? route('jobs.index', ['category' => $job->category->value])],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $job->title],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        $jobPosting = app(\App\Services\JobPostingSchema::class)->for($job);
        $jobPostingSchema = $jobPosting ? json_encode($jobPosting, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) : null;
        @endphp
        <script type="application/ld+json">{!! $breadcrumbSchema !!}</script>
        @if ($jobPostingSchema)
            <script type="application/ld+json">{!! $jobPostingSchema !!}</script>
        @endif
    </x-slot:head>

    <div id="read-progress" class="fixed top-16 left-0 z-40 h-1 w-0 bg-gradient-to-r from-brand-500 to-lime-accent transition-[width] duration-150" aria-hidden="true"></div>

    <section class="relative overflow-hidden bg-ink-950 pt-8 pb-28 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="absolute -top-40 -left-20 size-[28rem] rounded-full bg-brand-600/35 blur-[120px]"></div>
        <div class="container-page relative">
            <nav class="text-sm text-white/50" aria-label="Breadcrumb">
                <a href="{{ route('jobs.index') }}" class="hover:text-white">Jobs</a>
                <span class="mx-1.5">/</span>
                <a href="{{ app(\App\Services\LandingPages::class)->url(['category' => $job->category->value]) }}" class="hover:text-white">{{ $job->category->label() }}</a>
            </nav>
        </div>
    </section>

    <div class="container-page relative z-10 -mt-20 grid grid-cols-1 gap-8 lg:grid-cols-12">
        <article class="lg:col-span-8">
            <header class="card p-6 sm:p-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                    <x-company-logo :job="$job" size="lg" />
                    <div class="flex-1">
                        <p class="font-semibold text-brand-600">
                            @if ($job->company_website)
                                <a href="{{ $job->company_website }}" target="_blank" rel="noopener nofollow" class="hover:underline">{{ $job->company }} ↗</a>
                            @else
                                {{ $job->company }}
                            @endif
                        </p>
                        <h1 class="mt-1 text-3xl leading-tight font-extrabold sm:text-4xl">{{ $job->title }}</h1>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($job->isDirectPost())<span class="chip-lime">✓ Posted by the employer</span>@endif
                            @if ($job->location)<span class="chip">📍 {{ $job->location }}</span>@endif
                            <span class="chip-brand">{{ $job->work_mode->label() }}</span>
                            <span class="chip">{{ $job->job_type->label() }}</span>
                            <span class="chip">{{ $job->experience_level->label() }}</span>
                            @if ($job->salaryLabel())<span class="chip border-emerald-100 bg-emerald-50 text-emerald-700">💰 {{ $job->salaryLabel() }}</span>@endif
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-ink-100 pt-6">
                    <p class="text-sm text-ink-500">Posted {{ $job->posted_at?->diffForHumans() ?? 'recently' }} · {{ number_format($job->views) }} {{ \Illuminate\Support\Str::plural('view', $job->views) }} · {{ number_format($job->apply_clicks) }} {{ \Illuminate\Support\Str::plural('apply click', $job->apply_clicks) }}</p>
                    <div class="flex items-center gap-3">
                        <x-save-button :job="$job" class="[&_button]:size-11 [&>a]:size-11" />
                        <a href="{{ route('jobs.insights', $job) }}" rel="nofollow" class="btn-primary px-7 py-3 text-base">Continue to apply →</a>
                    </div>
                </div>
            </header>

            <section class="card mt-6 p-6 sm:p-8" aria-labelledby="about-role">
                <h2 id="about-role" class="text-2xl font-extrabold">About the role</h2>
                <div class="prose-job mt-5">
                    @forelse ($paragraphs as $paragraph)
                        <p>{{ $paragraph }}</p>
                        @if ($isDetailed && $loop->iteration === $splitAt)
                            <x-ad-slot placement="in-article" class="my-8" />
                        @endif
                    @empty
                        <p>The employer hasn’t shared a full description here. Continue to see preparation tips and the original posting.</p>
                    @endforelse
                </div>

                @if ($job->skills->isNotEmpty())
                    <h3 class="mt-8 text-lg font-bold">Skills mentioned</h3>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($job->skills as $skill)
                            <a href="{{ app(\App\Services\LandingPages::class)->url(['skills' => [$skill->slug]]) }}" class="chip-brand hover:bg-brand-100">#{{ $skill->name }}</a>
                        @endforeach
                    </div>
                @endif

                @php($browseMore = app(\App\Services\LandingPages::class)->forJob($job))
                @if ($browseMore !== [])
                    <h3 class="mt-8 text-lg font-bold">Browse similar jobs</h3>
                    <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                        @foreach ($browseMore as $page)
                            <li><a href="{{ route('landing', $page['slug']) }}" class="font-semibold text-brand-700 hover:text-brand-600">{{ $page['h1'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="mt-6 flex flex-col items-center justify-between gap-4 rounded-card bg-lime-accent p-6 sm:flex-row sm:p-8">
                <div>
                    <p class="font-display text-xl font-extrabold">Prepare before you apply</p>
                    <p class="text-sm text-ink-700">A quick skills checklist and common interview questions for this role.</p>
                </div>
                <a href="{{ route('jobs.insights', $job) }}" rel="nofollow" class="btn-dark shrink-0 px-7 py-3">Continue →</a>
            </div>

            @if ($similar->isNotEmpty())
                <section class="mt-12" aria-labelledby="similar">
                    <h2 id="similar" class="text-2xl font-extrabold">Similar jobs</h2>
                    <div class="mt-5 grid grid-cols-1 gap-4">
                        @foreach ($similar as $other)
                            <x-job-card :job="$other" />
                            @if ($isDetailed && $loop->iteration === 3 && ! $loop->last)
                                <x-ad-slot placement="in-feed" />
                            @endif
                        @endforeach
                    </div>
                </section>
            @endif
        </article>

        <aside class="space-y-6 lg:col-span-4">
            <div class="card p-6">
                <p class="font-display text-lg font-bold">Quick facts</p>
                <dl class="mt-4 space-y-3 text-sm">
                    @foreach (['Company' => $job->company, 'Category' => $job->category->label(), 'Job type' => $job->job_type->label(), 'Work mode' => $job->work_mode->label(), 'Level' => $job->experience_level->label(), 'Experience' => $job->experience, 'Salary' => $job->salaryLabel() ?? 'Not disclosed'] as $label => $value)
                        @continue(! $value)
                        <div class="flex justify-between gap-4 border-b border-ink-50 pb-3 last:border-0 last:pb-0">
                            <dt class="text-ink-400">{{ $label }}</dt>
                            <dd class="text-right font-semibold text-ink-800">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            @if ($isDetailed)
                <x-ad-slot placement="rectangle" />
            @endif

            @if ($companyJobs->isNotEmpty())
                <div class="card p-6">
                    <p class="font-display text-lg font-bold">More at {{ $job->company }}</p>
                    <ul class="mt-3 space-y-1">
                        @foreach ($companyJobs as $other)
                            <li><a href="{{ route('jobs.show', $other) }}" class="block rounded-lg px-2 py-2 text-sm font-medium text-ink-700 hover:bg-ink-50 hover:text-brand-700">{{ $other->title }}</a></li>
                        @endforeach
                    </ul>
                    <a href="{{ route('jobs.index', ['company' => $job->company]) }}" class="mt-2 inline-block px-2 text-sm font-semibold text-brand-600">All {{ $job->company }} jobs →</a>
                </div>
            @endif

            @if ($isDetailed)
                <div class="lg:sticky lg:top-24">
                    <x-ad-slot placement="sidebar" />
                </div>
            @endif
        </aside>
    </div>
</x-layout>
