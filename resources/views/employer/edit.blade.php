<x-account-shell title="Edit job post" :subtitle="$job->title.' · '.$job->company">
    <form method="POST" action="{{ route('account.jobs.update', $job) }}">
        @csrf
        @method('PUT')
        @include('employer.partials.form', ['job' => $job])
        <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('account.jobs.index') }}" class="text-sm font-semibold text-ink-500 hover:text-ink-900">← Back to my job posts</a>
            <button type="submit" class="btn-primary">Save changes</button>
        </div>
    </form>
</x-account-shell>
