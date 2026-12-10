<div class="space-y-4 text-sm">
    <dl class="grid grid-cols-2 gap-3">
        <div><dt class="font-semibold">Location</dt><dd>{{ $job->location }} ({{ $job->work_mode->label() }})</dd></div>
        <div><dt class="font-semibold">Type / level</dt><dd>{{ $job->job_type->label() }} · {{ $job->experience_level->label() }}</dd></div>
        <div><dt class="font-semibold">Salary</dt><dd>{{ $job->salary ?: 'Not disclosed' }}</dd></div>
        <div><dt class="font-semibold">Company website</dt><dd>{{ $job->company_website ?: '—' }}</dd></div>
        <div class="col-span-2"><dt class="font-semibold">Applications go to</dt><dd class="break-all">{{ $job->apply_url }}</dd></div>
        <div class="col-span-2"><dt class="font-semibold">Posted by</dt><dd>{{ $job->user?->name }} ({{ $job->user?->email }})</dd></div>
    </dl>
    <div class="max-h-96 overflow-y-auto whitespace-pre-line rounded-lg border p-4">{{ $job->description }}</div>
</div>
