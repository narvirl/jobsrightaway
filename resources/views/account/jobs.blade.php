<x-account-shell title="My job posts" subtitle="Posting is free, always.">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-500">{{ $jobs->total() }} {{ \Illuminate\Support\Str::plural('post', $jobs->total()) }}</p>
        <a href="{{ route('employer.create') }}" class="btn-primary">+ Post a job</a>
    </div>

    <div class="grid grid-cols-1 gap-4">
        @forelse ($jobs as $job)
            <article class="card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold">
                            @if ($job->isLive())
                                <a href="{{ route('jobs.show', $job) }}" class="hover:text-brand-600">{{ $job->title }}</a>
                            @else
                                {{ $job->title }}
                            @endif
                        </h2>
                        <p class="text-sm text-ink-500">{{ $job->company }} · {{ $job->location }} · posted {{ $job->created_at->diffForHumans() }}</p>
                    </div>
                    @if ($job->review_status)
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $job->review_status->badgeClasses() }}">{{ $job->review_status->label() }}</span>
                    @endif
                </div>
                @if ($job->review_note)
                    <p class="mt-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800"><strong>Reviewer note:</strong> {{ $job->review_note }}</p>
                @endif
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-ink-100 pt-4">
                    <p class="flex gap-5 text-sm text-ink-500">
                        <span><strong class="text-ink-900">{{ number_format($job->views) }}</strong> views</span>
                        <span><strong class="text-ink-900">{{ number_format($job->apply_clicks) }}</strong> apply clicks</span>
                    </p>
                    <div class="flex gap-2">
                        @unless ($job->review_status === \App\Enums\ReviewStatus::Closed)
                            <a href="{{ route('account.jobs.edit', $job) }}" class="btn-ghost !py-2 text-sm">Edit</a>
                            <form method="POST" action="{{ route('account.jobs.close', $job) }}" onsubmit="return confirm('Close this job? It will be removed from the site.')">
                                @csrf
                                <button type="submit" class="btn-ghost !py-2 text-sm text-rose-600">Close job</button>
                            </form>
                        @endunless
                    </div>
                </div>
            </article>
        @empty
            <div class="card px-6 py-16 text-center">
                <p class="text-5xl">📣</p>
                <h2 class="mt-4 text-2xl font-bold">Hiring? Post your first job free</h2>
                <p class="mx-auto mt-2 max-w-sm text-ink-500">Reach experienced professionals looking for their next role. No fees for you or for candidates.</p>
                <a href="{{ route('employer.create') }}" class="btn-dark mt-6">Post a job</a>
            </div>
        @endforelse
    </div>
    {{ $jobs->links('partials.pagination') }}
</x-account-shell>
