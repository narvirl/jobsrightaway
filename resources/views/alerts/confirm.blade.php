<x-layout title="Confirm your email" robots="noindex, nofollow" :ads="false">
    <section class="relative overflow-hidden bg-ink-950 py-20 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="container-page relative max-w-xl text-center">
            @if ($confirmed)
                <h1 class="text-4xl font-extrabold">Your job alerts are on</h1>
                <p class="mt-3 text-white/70">We’ll send {{ $profile->alert_frequency }} alerts to {{ $profile->email }}.</p>
                <a href="{{ route('jobs.index') }}" class="btn-lime mt-8">Browse jobs</a>
            @else
                <h1 class="text-4xl font-extrabold">Start your job alerts?</h1>
                <p class="mt-3 text-white/70">We’ll send {{ $profile->alert_frequency }} alerts to {{ $profile->email }}. You can stop them at any time.</p>
                <form method="POST" action="{{ request()->fullUrl() }}" class="mt-8">
                    @csrf
                    <button class="btn-lime px-8 py-3 text-base">Yes, start my alerts</button>
                </form>
            @endif
        </div>
    </section>
</x-layout>
