@php
    $countedAt = \Illuminate\Support\Carbon::parse($trends['counted_at']);
    $label = fn (string $category) => \App\Enums\JobCategory::from($category)->label();
    $landings = app(\App\Services\LandingPages::class);
    $fields = collect($trends['fields']);
    $mostRemote = $fields->sortByDesc('remote')->first();
    $leastRemote = $fields->sortBy('remote')->first();
    $mostOpenPay = $fields->sortByDesc('salary')->first();
    $mostEntry = $fields->sortByDesc('entry')->first();
    $headline = [
        ['Live jobs counted', number_format($trends['jobs'])],
        ['Added in the last 7 days', number_format($trends['new_this_week'])],
        ['Remote', $trends['remote_share'].'%'],
        ['Name a salary', $trends['salary_share'].'%'],
    ];
@endphp

<x-layout title="Tech hiring trends" description="Tech hiring figures counted from every live job on JobsRightAway: open roles by field, how many are remote or publish pay, top skills and top countries." :canonical="route('trends')">
    <section class="relative overflow-hidden bg-ink-950 py-20 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="container-page relative max-w-5xl">
            <p class="eyebrow !text-lime-accent">Hiring trends</p>
            <h1 class="mt-3 text-5xl font-extrabold">What tech employers are hiring for</h1>
            <p class="mt-5 max-w-3xl text-lg text-white/65">These figures come from the {{ number_format($trends['jobs']) }} jobs live on {{ config('seo.name') }}. They were last counted on <time datetime="{{ $countedAt->toDateString() }}">{{ $countedAt->format('j F Y') }}</time> and change as jobs open and close.</p>
        </div>
    </section>

    <div class="container-page max-w-5xl">
        <dl class="mt-12 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($headline as [$name, $figure])
                <div class="card p-6">
                    <dt class="text-sm text-ink-500">{{ $name }}</dt>
                    <dd class="mt-1 font-display text-3xl font-extrabold">{{ $figure }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($fields->isNotEmpty())
            <section class="mt-14" aria-labelledby="fields">
                <h2 id="fields" class="text-3xl font-extrabold">Open jobs by field</h2>
                <div class="prose-job mt-4 max-w-3xl">
                    <p>{{ $label($fields->first()['category']) }} has the most open jobs, with {{ number_format($fields->first()['jobs']) }}. {{ $label($mostRemote['category']) }} has the largest remote share at {{ $mostRemote['remote'] }}%@if ($leastRemote['remote'] < $mostRemote['remote']), against {{ $leastRemote['remote'] }}% in {{ $label($leastRemote['category']) }}@endif.</p>
                    @if ($mostEntry['entry'] > 0)
                        <p>If you are starting out, {{ $label($mostEntry['category']) }} has the highest share of entry-level jobs: {{ $mostEntry['entry'] }}%.@if ($mostOpenPay['salary'] > 0) Employers in {{ $label($mostOpenPay['category']) }} are the most likely to name a salary, in {{ $mostOpenPay['salary'] }}% of listings.@endif</p>
                    @endif
                </div>
                <div class="card mt-6 overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="border-b border-ink-100 text-ink-500">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Field</th>
                                @foreach (['Open jobs', 'Remote', 'Name a salary', 'Entry level', 'Senior or lead'] as $heading)
                                    <th scope="col" class="px-5 py-3 text-right font-semibold">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($fields as $field)
                                <tr class="border-b border-ink-50 last:border-0">
                                    <th scope="row" class="px-5 py-3 font-semibold"><a href="{{ $landings->url(['category' => $field['category']]) }}" class="text-brand-700 hover:text-brand-600">{{ $label($field['category']) }}</a></th>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ number_format($field['jobs']) }}</td>
                                    @foreach (['remote', 'salary', 'entry', 'senior'] as $share)
                                        <td class="px-5 py-3 text-right tabular-nums">{{ $field[$share] }}%</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if ($trends['field_skills'] !== [])
            <section class="mt-14" aria-labelledby="skills">
                <h2 id="skills" class="text-3xl font-extrabold">Skills employers name most, by field</h2>
                <div class="prose-job mt-4 max-w-3xl">
                    <p>The percentage is the share of jobs in that field that mention the skill. Many listings only show us a short summary, so the real shares are higher. Use the order as a guide to what to learn or put first on your resume.</p>
                </div>
                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($trends['field_skills'] as $category => $skills)
                        <div class="card p-6">
                            <h3 class="font-display text-lg font-bold">{{ $label($category) }}</h3>
                            <ol class="mt-3 space-y-2 text-sm">
                                @foreach ($skills as $skill)
                                    <li class="flex justify-between gap-4"><span class="text-ink-700">{{ $skill['name'] }}</span><span class="font-semibold tabular-nums">{{ $skill['share'] }}%</span></li>
                                @endforeach
                            </ol>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <x-ad-slot placement="in-article" class="mt-14" />

        <section class="mt-14 grid grid-cols-1 gap-6 md:grid-cols-2" aria-label="Seniority, work mode and countries">
            <div class="card p-6">
                <h2 class="text-xl font-bold">Seniority and work mode</h2>
                <dl class="mt-4 space-y-2 text-sm">
                    @foreach ($trends['levels'] as $level => $share)
                        <div class="flex justify-between gap-4"><dt>{{ \App\Enums\ExperienceLevel::from($level)->label() }}</dt><dd class="font-semibold tabular-nums">{{ $share }}%</dd></div>
                    @endforeach
                </dl>
                <dl class="mt-4 space-y-2 border-t border-ink-100 pt-4 text-sm">
                    @foreach ($trends['modes'] as $mode => $share)
                        <div class="flex justify-between gap-4"><dt>{{ \App\Enums\WorkMode::from($mode)->label() }}</dt><dd class="font-semibold tabular-nums">{{ $share }}%</dd></div>
                    @endforeach
                </dl>
            </div>
            @if ($trends['places'] !== [])
                <div class="card p-6">
                    <h2 class="text-xl font-bold">Countries and cities outside India</h2>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach ($trends['places'] as $place)
                            <li class="flex justify-between gap-4"><a href="{{ route('landing', $place['slug']) }}" class="font-semibold text-brand-700 hover:text-brand-600">{{ $place['name'] }}</a><span class="tabular-nums">{{ number_format($place['jobs']) }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <section class="mt-14" aria-labelledby="method">
            <h2 id="method" class="text-3xl font-extrabold">How we count</h2>
            <div class="prose-job mt-4 max-w-3xl">
                <p>We count every job that is live on this site. The jobs come from company career pages, applicant tracking systems and public job boards that we check once a day, so the figures describe our listings, not the whole job market. Our sources lean towards India, the Gulf and companies that hire remotely.</p>
                <p>Software reads the title and description to decide the field, seniority and skills, and it makes mistakes. A job counts as remote only when the source says so. An opening that an employer lists in several cities, or on more than one board, can be counted more than once. A city’s jobs are also included in its country’s total.</p>
                <p>You are welcome to quote these figures with a link to this page. For questions about them, <a href="{{ route('contact') }}" class="font-semibold text-brand-700">contact us</a>.</p>
            </div>
        </section>
    </div>
</x-layout>
