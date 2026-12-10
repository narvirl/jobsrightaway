Hi {{ $profile->firstName() }}, {{ $jobs->count() }} new {{ \Illuminate\Support\Str::plural('match', $jobs->count()) }} on {{ $siteName }}:

@foreach ($jobs as $job)
- {{ $job->title }} at {{ $job->company }}{{ $job->location ? ' ('.$job->location.')' : '' }}
  {{ $jobUrl($job) }}

@endforeach
Browse more: {{ $browseUrl }}

Unsubscribe: {{ $unsubscribeUrl }}
