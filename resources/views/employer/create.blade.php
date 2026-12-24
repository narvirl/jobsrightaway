<x-layout title="Post a job for free" :canonical="route('employer.create')" description="Post your job for free on JobsRightAway and reach experienced professionals in India and remote. No fees for employers or job seekers, ever.">
    <section class="relative overflow-hidden bg-ink-950 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="container-page relative grid grid-cols-1 gap-10 py-14 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-7">
                <p class="chip-lime">100% free · for employers and job seekers</p>
                <h1 class="mt-5 text-4xl font-extrabold tracking-tight sm:text-5xl">Hire experienced people. <span class="text-lime-accent">Pay nothing.</span></h1>
                <p class="mt-4 max-w-xl text-lg text-white/70">Thousands of skilled professionals, many recently laid off, search here every day for Flutter, mobile, AI and leadership roles. Post your opening in a few minutes. No fees, no credit card, no catch.</p>
            </div>
            <ul class="grid grid-cols-1 gap-3 text-sm lg:col-span-5">
                @foreach ([
                    ['✓', 'Free to post, free to apply', 'No plans, credits or featured upsells.'],
                    ['👀', 'Seen by the right people', 'Listed alongside thousands of jobs and sent in daily job alerts.'],
                    ['🛡️', 'Reviewed for quality', 'Every post is checked so candidates trust what they apply to.'],
                    ['📈', 'See how it performs', 'Track views and apply clicks from your account.'],
                ] as [$icon, $heading, $text])
                    <li class="flex gap-3 rounded-2xl border border-white/10 bg-white/5 p-4">
                        <span class="text-xl">{{ $icon }}</span>
                        <span><strong class="block text-white">{{ $heading }}</strong><span class="text-white/60">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="container-page py-12">
        @auth
            <div class="mx-auto max-w-3xl">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="eyebrow">Post a job</p>
                        <h2 class="mt-1 text-3xl font-extrabold">Tell candidates about the role</h2>
                    </div>
                    @if ($openPosts > 0)
                        <a href="{{ route('account.jobs.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">My job posts ({{ $openPosts }}) →</a>
                    @endif
                </div>
                <form method="POST" action="{{ route('employer.store') }}">
                    @csrf
                    @include('employer.partials.form', ['job' => $job])
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                        <p class="text-sm text-ink-500">Posts usually go live within a day after a quick review.</p>
                        <button type="submit" class="btn-primary">Submit job for free →</button>
                    </div>
                </form>
            </div>
        @else
            <div class="card mx-auto max-w-2xl p-8 text-center sm:p-12">
                <p class="text-5xl">🤝</p>
                <h2 class="mt-4 text-3xl font-extrabold">Create a free account to post</h2>
                <p class="mx-auto mt-3 max-w-md text-ink-500">One account works for hiring and job hunting. It takes 20 seconds, and you can manage, edit and close your posts any time.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('register', ['return' => route('employer.create')]) }}" class="btn-primary">Create free account</a>
                    <a href="{{ route('login', ['return' => route('employer.create')]) }}" class="btn-ghost">I already have an account</a>
                </div>
            </div>
        @endauth
    </section>
</x-layout>
