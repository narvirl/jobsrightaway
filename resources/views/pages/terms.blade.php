@php($site = config('app.name') === 'Laravel' ? 'JobsRightAway' : config('app.name'))
@php($domain = parse_url(config('app.url'), PHP_URL_HOST) ?: 'jobsrightaway.com')
@php($contact = 'support@'.$domain)
<x-layout title="Terms & Conditions" description="Read the Terms and Conditions governing your use of {{ $site }}." :canonical="route('terms')">
    <div class="container-page max-w-3xl py-16">
        <p class="eyebrow">Legal</p>
        <h1 class="mt-2 text-4xl font-extrabold">Terms &amp; Conditions</h1>
        <p class="mt-2 text-sm text-ink-400">Last updated: {{ \Illuminate\Support\Carbon::create(2026, 12, 11)->format('d F Y') }}</p>

        <div class="prose-job mt-10 space-y-10">

            <section>
                <h2 class="mb-3 text-xl font-bold">1. Acceptance of terms</h2>
                <p>By accessing or using <strong>{{ $site }}</strong> (<strong>{{ $domain }}</strong>), you agree to be bound by these Terms &amp; Conditions and our <a class="font-semibold text-brand-600 underline" href="{{ route('privacy') }}">Privacy Policy</a>. If you do not agree, please do not use the site.</p>
                <p class="mt-3">We may update these Terms from time to time. Continued use of {{ $site }} after any update constitutes acceptance of the revised Terms. We will indicate the date of the latest revision at the top of this page.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">2. What {{ $site }} does</h2>
                <p>{{ $site }} is a job aggregation platform. We collect publicly available job listings from company career pages, job boards, and employers who post directly on our platform, and make them searchable in one place.</p>
                <ul class="mt-3 ml-4 list-disc space-y-1.5 text-sm">
                    <li>We do <strong>not</strong> act as a recruitment agency or employment agency.</li>
                    <li>We do <strong>not</strong> handle or forward job applications on your behalf.</li>
                    <li>We do <strong>not</strong> guarantee that any listed position is currently open or that you will be considered for any role.</li>
                    <li>When you click "Apply", you are redirected to the employer's own website or application system.</li>
                </ul>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">3. User accounts</h2>
                <p>You may create a free account to save jobs, set up job alerts, and post jobs as an employer. By creating an account you agree to:</p>
                <ul class="mt-3 ml-4 list-disc space-y-1.5 text-sm">
                    <li>Provide accurate and truthful registration information.</li>
                    <li>Keep your password confidential and notify us immediately of any unauthorised access.</li>
                    <li>Be solely responsible for all activity that occurs under your account.</li>
                    <li>Not share your account with any other person.</li>
                </ul>
                <p class="mt-3">We reserve the right to suspend or terminate accounts that violate these Terms.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">4. Job listings accuracy</h2>
                <p>Job listings on {{ $site }} are aggregated from public sources. We make reasonable efforts to keep listings accurate and up to date, but we cannot guarantee that:</p>
                <ul class="mt-3 ml-4 list-disc space-y-1.5 text-sm">
                    <li>Any listed vacancy is still open at the time you view it.</li>
                    <li>Salary, location, or role details are complete or current.</li>
                    <li>An employer will respond to or consider your application.</li>
                </ul>
                <p class="mt-3">Always verify the job directly with the employer before applying. {{ $site }} accepts no liability for inaccurate or outdated listings.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">5. Employer postings</h2>
                <p>Employers who post jobs directly on {{ $site }} agree that:</p>
                <ul class="mt-3 ml-4 list-disc space-y-1.5 text-sm">
                    <li>All posted information is accurate, lawful, and not misleading.</li>
                    <li>Listings do not discriminate unlawfully on the basis of age, gender, race, religion, disability, national origin, or any other protected characteristic.</li>
                    <li>Listings are for genuine employment opportunities, not for multi-level marketing, commission-only roles presented as salaried, or any fraudulent purpose.</li>
                    <li>{{ $site }} may remove any listing at its sole discretion that violates these Terms or applicable law.</li>
                </ul>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">6. Acceptable use</h2>
                <p>You agree not to:</p>
                <ul class="mt-3 ml-4 list-disc space-y-1.5 text-sm">
                    <li>Scrape, crawl, or bulk-download content from {{ $site }} without prior written permission.</li>
                    <li>Use automated bots, scripts, or tools to access the site in a way that impairs performance or service availability.</li>
                    <li>Attempt to gain unauthorised access to any system, database, or account.</li>
                    <li>Post or transmit any content that is unlawful, defamatory, harassing, fraudulent, or harmful.</li>
                    <li>Use the site for any purpose that violates applicable local, national, or international law.</li>
                    <li>Reproduce, redistribute, or sell any part of {{ $site }}'s content without permission.</li>
                </ul>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">7. Intellectual property</h2>
                <p>The {{ $site }} name, logo, design, and original content (excluding third-party job listings) are owned by us or our licensors and are protected by copyright and other intellectual property laws. Job listing content (titles, descriptions, company names) belongs to the respective employers and is reproduced for informational purposes under fair use / fair dealing principles.</p>
                <p class="mt-3">You may not use our trademarks or branding without prior written consent.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">8. Third-party links</h2>
                <p>{{ $site }} contains links to third-party websites (employer career pages, job boards, advertiser sites). We have no control over the content or practices of those sites and accept no responsibility for them. Visiting a third-party site is at your own risk; please review their own privacy and terms policies.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">9. Advertising</h2>
                <p>{{ $site }} is free to use because it displays third-party advertisements. Ads are served by Google AdSense and other networks. We are not responsible for the content of advertisements. Clicking an ad takes you away from {{ $site }}; we are not responsible for the destination site.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">10. Disclaimer of warranties</h2>
                <p>{{ $site }} is provided "as is" and "as available" without any warranty of any kind, express or implied, including but not limited to warranties of merchantability, fitness for a particular purpose, or non-infringement. We do not warrant that the site will be uninterrupted, error-free, or free of viruses or other harmful components.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">11. Limitation of liability</h2>
                <p>To the maximum extent permitted by applicable law, {{ $site }} and its operators shall not be liable for any indirect, incidental, special, consequential, or punitive damages — including loss of profits, data, goodwill, or other intangible losses — arising out of or in connection with your use of (or inability to use) the site, even if we have been advised of the possibility of such damages.</p>
                <p class="mt-3">Our total aggregate liability for any claim arising out of these Terms shall not exceed the amount you paid us in the 12 months preceding the claim (which for free users is zero).</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">12. Indemnification</h2>
                <p>You agree to indemnify and hold harmless {{ $site }} and its operators, directors, employees, and agents from and against any claims, damages, liabilities, costs, or expenses (including reasonable legal fees) arising out of your breach of these Terms or misuse of the site.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">13. Termination</h2>
                <p>We may suspend or terminate your access to {{ $site }} at any time, with or without notice, if we believe you have violated these Terms. You may delete your account at any time from your account settings. Termination does not waive any rights or obligations that arose before the termination date.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">14. Governing law</h2>
                <p>These Terms are governed by and construed in accordance with the laws of India. Any disputes arising out of these Terms shall be subject to the exclusive jurisdiction of the courts of India.</p>
            </section>

            <section>
                <h2 class="mb-3 text-xl font-bold">15. Contact us</h2>
                <p>Questions about these Terms:</p>
                <p class="mt-2"><a class="font-semibold text-brand-600 underline" href="mailto:{{ $contact }}">{{ $contact }}</a></p>
            </section>

        </div>
    </div>
</x-layout>
