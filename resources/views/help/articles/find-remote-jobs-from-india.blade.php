<section>
    <h2 class="mb-3 text-xl font-bold">Search remote jobs from India in three steps</h2>
    <ol class="mb-4 list-decimal space-y-1 pl-6 text-ink-700">
        <li>Open <a href="{{ app(\App\Services\LandingPages::class)->url(['mode' => ['remote']]) }}" class="font-semibold text-brand-700">Remote jobs</a>, or pick <strong>Remote</strong> under work mode on any search.</li>
        <li>Add one or two skills you are strongest in, and your experience level.</li>
        <li>Open each job and check the location line and description for country or time-zone limits.</li>
    </ol>
</section>

<section>
    <h2 class="mb-3 text-xl font-bold">Read the location line carefully</h2>
    <p>“Remote” can mean different things. Some employers hire from anywhere. Others hire remotely only within one country or region, or ask you to overlap with their working hours. The job’s location and the employer’s own description are the best guide. If neither mentions India or a worldwide hire, ask the employer before you spend time on a long application.</p>
</section>

<section>
    <h2 class="mb-3 text-xl font-bold">Prefer working in India?</h2>
    <p>Use <a href="{{ app(\App\Services\LandingPages::class)->url(['india' => 1]) }}" class="font-semibold text-brand-700">Jobs in India</a> for roles based in Indian cities, and combine it with the hybrid or on-site work mode if you want an office. You can also <a href="{{ route('help.show', 'how-job-alerts-work') }}" class="font-semibold text-brand-700">set up job alerts</a> with remote as your preferred work mode.</p>
</section>

<section>
    <h2 class="mb-3 text-xl font-bold">Stay safe with remote offers</h2>
    <p>Genuine remote employers do not ask you to pay for equipment, training or a “registration”. Interviews usually happen on video. If an offer arrives without any interview, or asks for money or bank details up front, stop and check the company first.</p>
</section>
