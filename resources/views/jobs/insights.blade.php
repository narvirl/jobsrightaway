<x-layout robots="noindex, follow" :title="'Prepare to apply: '.$job->title" :description="'Skills checklist, interview questions and tips for the '.$job->title.' role at '.$job->company.'.'">
    <section class="relative overflow-hidden bg-ink-950 pt-8 pb-28 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="absolute -right-20 -bottom-40 size-[28rem] rounded-full bg-lime-accent/20 blur-[120px]"></div>
        <div class="container-page relative">
            <x-journey :current="2" dark />
            <p class="eyebrow mt-8 !text-lime-accent">Before you apply</p>
            <h1 class="mt-2 max-w-3xl text-4xl font-extrabold sm:text-5xl">Stand out for <span class="text-gradient">{{ $job->title }}</span></h1>
            <p class="mt-3 text-white/60">at {{ $job->company }} · {{ number_format($categoryCount) }} other {{ strtolower($job->category->label()) }} roles are open right now</p>
        </div>
    </section>

    <div class="container-page relative z-10 -mt-20 grid gap-8 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-8">
            @if ($job->skills->isNotEmpty())
                <section class="card p-6 sm:p-8" data-skill-check aria-labelledby="checklist">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 id="checklist" class="text-2xl font-extrabold">Your skills checklist</h2>
                            <p class="mt-1 text-sm text-ink-500">Tick what you’ve used at work or in projects.</p>
                        </div>
                        <div class="text-right">
                            <p class="font-display text-4xl font-extrabold text-brand-600"><span data-skill-score>0</span>%</p>
                            <p class="text-xs font-semibold text-ink-400">match</p>
                        </div>
                    </div>
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-ink-100"><div data-skill-bar class="h-full w-0 rounded-full bg-gradient-to-r from-brand-500 to-lime-accent transition-all duration-500"></div></div>
                    <div class="mt-6 grid gap-2 sm:grid-cols-2">
                        @foreach ($job->skills as $skill)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-ink-100 p-3.5 text-sm font-medium transition hover:border-brand-400 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                <input type="checkbox" class="size-4 accent-brand-600" data-skill="{{ $skill->name }}">
                                {{ $skill->name }}
                            </label>
                        @endforeach
                    </div>
                    <p data-skill-message class="mt-4 hidden rounded-xl bg-ink-50 p-4 text-sm text-ink-700"></p>
                </section>
            @endif

            <x-ad-slot placement="in-article" />

            <section class="card p-6 sm:p-8" aria-labelledby="tips">
                <h2 id="tips" class="text-2xl font-extrabold">4 ways to stand out</h2>
                <ol class="mt-5 grid gap-4 sm:grid-cols-2">
                    @foreach ($insights['tips'] as $tip)
                        <li class="rounded-2xl bg-ink-50 p-5">
                            <span class="font-display text-3xl font-extrabold text-brand-600/30">0{{ $loop->iteration }}</span>
                            <p class="mt-2 text-sm leading-6 text-ink-700">{{ $tip }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section class="card p-6 sm:p-8" aria-labelledby="questions">
                <h2 id="questions" class="text-2xl font-extrabold">Questions you may be asked</h2>
                <div class="mt-5 space-y-3">
                    @foreach ($insights['questions'] as $question)
                        <details class="group rounded-2xl border border-ink-100 p-5 open:bg-brand-50/50">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold">
                                {{ $question }}
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-ink-100 transition group-open:rotate-45">+</span>
                            </summary>
                            <p class="mt-3 text-sm leading-6 text-ink-600">Answer with the STAR method: the <strong>situation</strong>, your <strong>task</strong>, the <strong>action</strong> you took and a measurable <strong>result</strong>. Keep it under two minutes and tie it back to {{ $job->company }}’s needs.</p>
                        </details>
                    @endforeach
                </div>
            </section>

            <section class="card p-6 sm:p-8" aria-labelledby="pay">
                <h2 id="pay" class="text-2xl font-extrabold">Pay snapshot</h2>
                @if ($job->salary)
                    <p class="mt-3 text-ink-600">The posting lists <strong class="text-ink-900">{{ $job->salary }}</strong>. Anchor your expectations to the upper half if you match most of the skills above.</p>
                @else
                    <p class="mt-3 text-ink-600">{{ $job->company }} didn’t publish a range. Compare with similar {{ $job->experience_level->label() }} roles that do:</p>
                    <a href="{{ route('jobs.index', ['category' => $job->category->value, 'salary' => 1, 'level' => [$job->experience_level->value]]) }}" class="mt-3 inline-block text-sm font-semibold text-brand-600">See salaries for similar roles →</a>
                @endif
            </section>

            {{-- Next step --}}
            <section class="relative overflow-hidden rounded-[2rem] bg-brand-600 p-8 text-white sm:p-10">
                <div class="absolute -top-16 -right-16 size-56 rounded-full bg-lime-accent/30 blur-3xl"></div>
                <h2 class="relative text-3xl font-extrabold">Ready? Save your profile, then apply.</h2>
                <p class="relative mt-3 max-w-xl text-white/75">3 quick steps. We’ll use it to send you similar jobs, then take you to {{ $job->company }}’s official application page. Your details are not sent to {{ $job->company }}.</p>
                <div class="relative mt-6 flex flex-wrap items-center gap-x-6 gap-y-3">
                    <a href="{{ route('jobs.apply', $job) }}" class="btn-lime px-8 py-4 text-base">{{ auth()->user()?->profile?->isComplete() ? 'Continue with my profile →' : 'Start my profile →' }}</a>
                    <a href="{{ route('jobs.go', $job) }}" target="_blank" rel="noopener nofollow" class="text-sm text-white/70 underline underline-offset-4 hover:text-white">Skip and apply on the employer’s site ↗</a>
                </div>
            </section>
        </div>

        <aside class="space-y-6 lg:col-span-4">
            <div class="card flex items-center gap-4 p-5">
                <x-company-logo :job="$job" />
                <div class="min-w-0">
                    <p class="truncate font-display font-bold">{{ $job->title }}</p>
                    <p class="truncate text-sm text-ink-500">{{ $job->company }} · {{ $job->work_mode->label() }}</p>
                    <a href="{{ route('jobs.show', $job) }}" class="text-xs font-semibold text-brand-600">← Back to job</a>
                </div>
            </div>
            <x-ad-slot placement="rectangle" />
            @if ($similar->isNotEmpty())
                <div class="card p-6">
                    <p class="font-display text-lg font-bold">You might also like</p>
                    <ul class="mt-3 space-y-3">
                        @foreach ($similar as $other)
                            <li>
                                <a href="{{ route('jobs.show', $other) }}" class="flex items-center gap-3 rounded-xl p-2 hover:bg-ink-50">
                                    <x-company-logo :job="$other" size="sm" />
                                    <span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ $other->title }}</span><span class="block truncate text-xs text-ink-400">{{ $other->company }}</span></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="lg:sticky lg:top-24"><x-ad-slot placement="sidebar" /></div>
        </aside>
    </div>
</x-layout>
