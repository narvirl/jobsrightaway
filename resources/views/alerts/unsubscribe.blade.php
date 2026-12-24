<x-layout title="Job alerts" robots="noindex, nofollow" :ads="false">
    <section class="relative overflow-hidden bg-ink-950 py-20 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="container-page relative max-w-xl text-center">
            @if ($unsubscribed)
                <p class="text-5xl" aria-hidden="true">👋</p>
                <h1 class="mt-4 text-4xl font-extrabold">You’re unsubscribed</h1>
                <p class="mt-3 text-white/60">We won’t send job alerts to {{ $profile->email }} anymore.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('jobs.index') }}" class="btn-lime">Browse jobs</a>
                    <a href="{{ route('profile.step', 1) }}" class="btn border border-white/20 text-white hover:bg-white/10">Set up new alerts</a>
                </div>
            @else
                <h1 class="text-4xl font-extrabold">Stop job alerts?</h1>
                <p class="mt-3 text-white/60">We’ll stop emailing {{ $profile->email }}. You can sign up again any time.</p>
                <form method="POST" action="{{ request()->fullUrl() }}" class="mt-8">
                    @csrf
                    <button class="btn-lime px-8 py-3 text-base">Unsubscribe</button>
                </form>
                <a href="{{ route('jobs.index') }}" class="mt-5 inline-block text-sm text-white/60 underline underline-offset-4 hover:text-white">Keep my alerts and browse jobs</a>
            @endif
        </div>
    </section>
</x-layout>
