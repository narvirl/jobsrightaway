@php($site = config('app.name') === 'Laravel' ? 'JobsRightAway' : config('app.name'))
@php($domain = parse_url(config('app.url'), PHP_URL_HOST) ?: 'jobsrightaway.com')
@php($contact = 'support@'.$domain)
<x-layout title="Privacy Policy" description="Learn how {{ $site }} collects, uses and protects your personal data." :canonical="route('privacy')">
    <div class="container-page max-w-3xl py-16">
        <p class="eyebrow">Legal</p>
        <h1 class="mt-2 text-4xl font-extrabold">Privacy Policy</h1>
        <p class="mt-2 text-sm text-ink-400">Last updated: {{ \Illuminate\Support\Carbon::create(2026, 12, 11)->format('d F Y') }}</p>

        <div class="prose-job mt-10 space-y-10">

            <section>
                <h2 class="mb-3 text-xl font-bold">1. Who we are</h2>
                <p>{{ $site }} (<strong>{{ $domain }}</strong>) is a job aggregation platform that collects and displays technology job listings from public company career pages and job boards. When you apply for a job, you are taken directly to the employer's own website — we do not handle your application or share your data with employers.</p>
                <p class="mt-3">For the purposes of applicable data-protection law, we act as the data controller for personal data you provide directly to us.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">2. Data we collect and why</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm border-collapse">
                        <thead>
                            <tr class="border-b border-ink-200 text-left">
                                <th class="py-2 pr-4 font-semibold">What we collect</th>
                                <th class="py-2 pr-4 font-semibold">Why</th>
                                <th class="py-2 font-semibold">Legal basis</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100">
                            <tr><td class="py-2 pr-4">Name &amp; email address</td><td class="py-2 pr-4">To create your account and send job alerts</td><td class="py-2">Consent / Contract</td></tr>
                            <tr><td class="py-2 pr-4">Job preferences (title, skills, location, type)</td><td class="py-2 pr-4">To match and filter job alert emails</td><td class="py-2">Consent</td></tr>
                            <tr><td class="py-2 pr-4">Optional phone number and links</td><td class="py-2 pr-4">Profile completeness (never shared)</td><td class="py-2">Consent</td></tr>
                            <tr><td class="py-2 pr-4">Pages viewed &amp; jobs clicked</td><td class="py-2 pr-4">To improve recommendations and detect abuse</td><td class="py-2">Legitimate interest</td></tr>
                            <tr><td class="py-2 pr-4">IP address &amp; browser info</td><td class="py-2 pr-4">Security, fraud prevention, analytics</td><td class="py-2">Legitimate interest</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-sm text-ink-500">We never ask for CVs, government IDs, payment details, or passwords to third-party services.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">3. Job alerts and email communications</h2>
                <p>If you create a job-alert profile, we send you matching jobs at the frequency you chose. Every alert email contains a one-click unsubscribe link. You can also delete your profile at any time from your account settings. We will not email you for any purpose unrelated to job alerts unless you have separately opted in.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">4. Cookies</h2>
                <p>We use the following types of cookies:</p>
                <ul class="mt-3 ml-4 list-disc space-y-1.5 text-sm">
                    <li><strong>Essential cookies</strong> — required for the site to function (session management, CSRF protection, remembering your sign-in).</li>
                    <li><strong>Analytics cookies</strong> — help us understand which pages are popular and how visitors navigate the site, so we can improve it.@if (app(\App\Services\GoogleAnalytics::class)->measurementId()) We use Google Analytics for this; you can opt out with the <a class="font-semibold text-brand-600 underline" href="https://tools.google.com/dlpage/gaoptout" target="_blank" rel="noopener noreferrer">Google Analytics opt-out add-on</a>.@endif</li>
                    <li><strong>Advertising cookies</strong> — this site is free because it shows ads. Third-party vendors, including Google AdSense, use cookies to serve ads based on your prior visits to this and other websites. You can opt out of personalised ads at <a class="font-semibold text-brand-600 underline" href="https://adssettings.google.com" target="_blank" rel="noopener noreferrer">Google Ads Settings</a> or <a class="font-semibold text-brand-600 underline" href="https://www.aboutads.info/choices/" target="_blank" rel="noopener noreferrer">aboutads.info</a>.</li>
                </ul>
                <p class="mt-3">Most browsers let you refuse or delete cookies. Blocking essential cookies will prevent sign-in from working.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">5. Third-party services</h2>
                <ul class="ml-4 list-disc space-y-1.5 text-sm">
                    <li><strong>Google AdSense</strong> — serves contextual and interest-based advertisements. See <a class="font-semibold text-brand-600 underline" href="https://policies.google.com/privacy" target="_blank" rel="noopener noreferrer">Google's Privacy Policy</a>.</li>
                    @if (app(\App\Services\GoogleAnalytics::class)->measurementId())
                        <li><strong>Google Analytics</strong> — measures visits, pages viewed, time on pages, traffic sources and approximate location (country or city) so we can improve the site. It does not receive your name, email or profile. See <a class="font-semibold text-brand-600 underline" href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener noreferrer">how Google uses data from sites that use its services</a>.</li>
                    @endif
                    <li><strong>Email delivery provider</strong> — used to send job-alert emails on our behalf. They process your email address under a data-processing agreement.</li>
                    <li><strong>Hosting provider</strong> — our servers are operated by Hostinger. Your data is stored on servers in their infrastructure.</li>
                </ul>
                <p class="mt-3 text-sm">We do not sell, rent, or trade your personal information to any third party for their own marketing purposes.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">6. Data retention</h2>
                <p>We keep your account and profile data for as long as your account is active. If you delete your account, we remove your personal data within 30 days, except where we are required to retain it for legal or fraud-prevention purposes (up to 7 years).</p>
                <p class="mt-3">Server logs that contain IP addresses are retained for up to 90 days.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">7. Your rights</h2>
                <p>Depending on your location, you may have the right to:</p>
                <ul class="mt-3 ml-4 list-disc space-y-1.5 text-sm">
                    <li><strong>Access</strong> — request a copy of the personal data we hold about you.</li>
                    <li><strong>Correction</strong> — ask us to correct inaccurate data.</li>
                    <li><strong>Erasure</strong> — request deletion of your personal data ("right to be forgotten").</li>
                    <li><strong>Restriction</strong> — ask us to stop processing your data in certain ways.</li>
                    <li><strong>Portability</strong> — receive your data in a machine-readable format.</li>
                    <li><strong>Objection</strong> — object to processing based on legitimate interests.</li>
                    <li><strong>Withdraw consent</strong> — unsubscribe from job alerts at any time without affecting your account.</li>
                </ul>
                <p class="mt-3">To exercise any of these rights, email us at <a class="font-semibold text-brand-600 underline" href="mailto:{{ $contact }}">{{ $contact }}</a>. We will respond within 30 days.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">8. Job listings disclaimer</h2>
                <p>Job listings are sourced from public company career pages and job boards. We display them for informational purposes only. We cannot guarantee that a listed role is still open; always verify on the employer's own website before applying. {{ $site }} is not a party to any employment agreement and does not handle applications.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">9. Children's privacy</h2>
                <p>{{ $site }} is intended for users who are 16 years of age or older. We do not knowingly collect personal data from children under 16. If you believe a child has provided us with personal data, please contact us and we will delete it promptly.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">10. Changes to this policy</h2>
                <p>We may update this Privacy Policy from time to time. When we do, we will revise the "Last updated" date at the top of this page. Continued use of {{ $site }} after changes are posted constitutes your acceptance of the revised policy.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">11. Contact us</h2>
                <p>Questions, deletion requests, or data-access requests:</p>
                <p class="mt-2"><a class="font-semibold text-brand-600 underline" href="mailto:{{ $contact }}">{{ $contact }}</a></p>
            </section>

        </div>
    </div>
</x-layout>
