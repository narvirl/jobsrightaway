<x-account-shell title="Saved jobs" :subtitle="$jobs->total().' '.\Illuminate\Support\Str::plural('job', $jobs->total()).' saved'">
    <div class="grid gap-4">
        @forelse ($jobs as $job)
            <div @class(['relative', 'opacity-60' => ! $job->is_active])>
                <x-job-card :job="$job" />
                @unless ($job->is_active)
                    <span class="chip absolute bottom-4 left-20 border-red-100 bg-red-50 text-red-700">No longer available</span>
                @endunless
            </div>
            @if ($loop->iteration % config('ads.in_feed_every') === 0 && ! $loop->last)
                <x-ad-slot placement="in-feed" />
            @endif
        @empty
            <div class="card px-6 py-16 text-center">
                <p class="text-5xl">♡</p>
                <h2 class="mt-4 text-2xl font-bold">No saved jobs yet</h2>
                <p class="mx-auto mt-2 max-w-sm text-ink-500">Tap the heart on any job to keep it here for later.</p>
                <a href="{{ route('jobs.index') }}" class="btn-dark mt-6">Find jobs</a>
            </div>
        @endforelse
    </div>
    {{ $jobs->links('partials.pagination') }}
</x-account-shell>
