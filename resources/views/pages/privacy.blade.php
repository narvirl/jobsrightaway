@php($site = config('app.name') === 'Laravel' ? 'JobsRightAway' : config('app.name'))
<x-layout title="Privacy & cookies">
    <div class="container-page max-w-3xl py-16">
        <p class="eyebrow">Legal</p>
        <h1 class="mt-2 text-4xl font-extrabold">Privacy & cookie policy</h1>
        <p class="mt-2 text-sm text-ink-400">Last updated {{ now()->toFormattedDateString() }}</p>

        <div class="prose-job mt-10 space-y-8">
            <section>
                <h2 class="mb-3 text-xl font-bold">Who we are</h2>
                <p>{{ $site }} is a job search website that lists openings collected from public company career pages and job boards. You apply for jobs on the employer’s own website.</p>
            </section>
            <section>
                <h2 class="mb-3 text-xl font-bold">What we collect</h2>
                <p>If you create a job-alert profile we store the details you enter (name, email, optional phone, city, job title, experience, skills, preferences and optional links), plus basic usage information such as pages viewed during your visit. We do not send your profile to employers.</p>
            </section>
            <section>
                <h2 class="mb-3 text-xl font-bold">How we use it</h2>
                <p>To email you matching jobs at the frequency you chose (only if you consented), to improve recommendations, and to keep the site secure. You can unsubscribe from any email or ask us to delete your profile at any time.</p>
            </section>
            <section>
                <h2 class="mb-3 text-xl font-bold">Advertising & cookies</h2>
                <p>This site is free because it shows ads. Third-party vendors, including Google, use cookies to serve ads based on your prior visits to this and other websites. Google’s use of advertising cookies enables it and its partners to serve ads to you based on your visits to this site and/or other sites on the Internet.</p>
                <p>You can opt out of personalised advertising by visiting <a class="font-semibold text-brand-600 underline" href="https://adssettings.google.com" target="_blank" rel="noopener">Google Ads Settings</a> or <a class="font-semibold text-brand-600 underline" href="https://www.aboutads.info/choices/" target="_blank" rel="noopener">aboutads.info</a>. We also use a session cookie to remember your progress through forms.</p>
            </section>
            <section>
                <h2 class="mb-3 text-xl font-bold">Job listings</h2>
                <p>Listings belong to their respective employers and are shown for information. We can’t guarantee a role is still open; always check the original posting.</p>
            </section>
            <section>
                <h2 class="mb-3 text-xl font-bold">Contact</h2>
                <p>Questions or deletion requests: contact us at the email address shown in our job-alert emails.</p>
            </section>
        </div>
    </div>
</x-layout>
