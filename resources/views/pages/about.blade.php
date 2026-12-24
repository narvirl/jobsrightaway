<x-layout title="About us" description="JobsRightAway collects fresh tech jobs from company career pages and job boards every day and makes them searchable by skill, location and job type. Free for everyone." :canonical="route('about')">
    <section class="relative overflow-hidden bg-ink-950 py-20 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="container-page relative max-w-3xl">
            <p class="eyebrow !text-lime-accent">About us</p>
            <h1 class="mt-3 text-5xl font-extrabold">Every tech job, one calm search.</h1>
            <p class="mt-5 text-lg text-white/65">We collect fresh openings from company career pages and public job boards every day, tidy them up, and make them searchable by skill, location and job type.</p>
        </div>
    </section>
    <div class="container-page mt-12 grid grid-cols-1 max-w-5xl gap-6 md:grid-cols-3">
        @foreach ([['🔄', 'Refreshed daily', 'Our crawler runs every morning, adds new roles and retires closed ones.'], ['🧭', 'Organised for you', 'Each job is tagged with skills, work mode, job type and seniority.'], ['🤝', 'Apply at the source', 'You always apply on the employer’s own site. We never apply on your behalf.']] as [$icon, $title, $text])
            <div class="card p-6"><p class="text-3xl">{{ $icon }}</p><p class="mt-3 font-display text-lg font-bold">{{ $title }}</p><p class="mt-2 text-sm text-ink-600">{{ $text }}</p></div>
        @endforeach
    </div>
    <div class="container-page mt-14 max-w-5xl">
        <div class="prose-job max-w-3xl space-y-10">
            <section>
                <h2 class="mb-3 text-2xl font-extrabold">Where the jobs come from</h2>
                <p>Once a day we check company career pages, applicant tracking systems and public job boards for openings. We drop copies we recognise, sort each job by field, and tag it with its skills, work mode, job type and seniority. Employers can also <a href="{{ route('employer.create') }}" class="font-semibold text-brand-700">post a job here for free</a>. A person reads every one of those posts before it goes live.</p>
                <p>We take a job down once it has been missing from its source for {{ config('jobscraper.expire_after_days') }} days, and no job stays longer than {{ config('jobscraper.max_age_days') }} days.</p>
            </section>
            <section>
                <h2 class="mb-3 text-2xl font-extrabold">What we cannot promise</h2>
                <p>Sorting tens of thousands of listings is done by software, and it gets some wrong. A job can carry the wrong field, or stay up for several days after the employer has filled it. Some boards share only a short summary, so you may need to open the original posting for the full description. If you see a listing that is wrong or looks like a scam, email <a href="mailto:{{ config('seo.contact_email') }}" class="font-semibold text-brand-700">{{ config('seo.contact_email') }}</a> with its link.</p>
            </section>
            <section>
                <h2 class="mb-3 text-2xl font-extrabold">How the site pays for itself</h2>
                <p>Searching, applying and posting are free. The site earns money from ads and from sponsored listings supplied by partner job networks, and both are labelled. Employers cannot pay to move a job up our own results.</p>
            </section>
            <section>
                <h2 class="mb-3 text-2xl font-extrabold">Guides and figures</h2>
                <p>We also write <a href="{{ route('help.index') }}" class="font-semibold text-brand-700">career guides</a> and publish <a href="{{ route('trends') }}" class="font-semibold text-brand-700">hiring trends</a> counted from the jobs on this site.</p>
            </section>
        </div>
    </div>
    @if (config('seo.coffee_url'))
        <div class="container-page mt-10 max-w-5xl">
            <div class="flex flex-col items-center justify-between gap-4 rounded-card bg-lime-accent p-6 sm:flex-row sm:p-8">
                <div>
                    <p class="font-display text-xl font-extrabold">Like JobsRightAway?</p>
                    <p class="text-sm text-ink-700">It's free for everyone. A coffee helps keep the job feed fresh every day.</p>
                </div>
                <a href="{{ config('seo.coffee_url') }}" target="_blank" rel="noopener" class="shrink-0"><img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" alt="Buy Me A Coffee" width="217" height="60" loading="lazy" decoding="async" style="height:60px;width:217px"></a>
            </div>
        </div>
    @endif
    <div class="container-page mt-10 max-w-5xl"><x-ad-slot placement="leaderboard" /></div>
</x-layout>
