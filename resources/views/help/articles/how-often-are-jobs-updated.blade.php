<section>
    <h2 class="mb-3 text-xl font-bold">Where the latest job openings come from</h2>
    <p>Every day {{ config('seo.name') }} checks company career pages, applicant tracking systems and public job boards for new roles. Each new job is tidied up and tagged with its skills, job type, work mode and experience level, so filters work the same way across every source. Employers can also <a href="{{ route('help.show', 'post-a-job-for-free') }}" class="font-semibold text-brand-700">post jobs directly</a>, and those go live after a quick review.</p>
</section>

<section>
    <h2 class="mb-3 text-xl font-bold">How closed jobs are removed</h2>
    <p>When a role stops appearing at its source, or has been listed for a long time, we hide it from search. If you open an old link, the page tells you the job is gone and points you to similar ones. This keeps you from applying to jobs that no longer exist.</p>
</section>

<section>
    <h2 class="mb-3 text-xl font-bold">How to see only new jobs</h2>
    <ul class="mb-4 list-disc space-y-1 pl-6 text-ink-700">
        <li>Open <a href="{{ route('jobs.index', ['posted' => 1]) }}" class="font-semibold text-brand-700">jobs posted today</a>.</li>
        <li>On the jobs page, use the <strong>Date posted</strong> filter or sort by <strong>Newest</strong>.</li>
        <li>Turn on <a href="{{ route('help.show', 'how-job-alerts-work') }}" class="font-semibold text-brand-700">job alerts</a> to get new matches by email after each refresh.</li>
    </ul>
</section>
