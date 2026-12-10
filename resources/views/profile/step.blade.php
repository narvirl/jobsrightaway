@php
    $value = fn (string $field, $default = null) => old($field, data_get($draft, "step{$step}.{$field}", data_get($draft, "prefill{$step}.{$field}", $default)));
@endphp

<x-layout :title="'Job alerts · '.$steps[$step]['title']" robots="noindex, nofollow">
    <section class="relative overflow-hidden bg-ink-950 pt-8 pb-28 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="absolute -top-40 right-0 size-[26rem] rounded-full bg-brand-600/40 blur-[120px]"></div>
        <div class="container-page relative">
            @if ($job)
                <x-journey :current="3" dark />
            @endif
            <p class="eyebrow mt-8 !text-lime-accent">Step {{ $step }} of {{ count($steps) }}</p>
            <h1 class="mt-2 text-4xl font-extrabold sm:text-5xl">{{ $steps[$step]['title'] }}</h1>
            <p class="mt-2 text-white/60">{{ $steps[$step]['subtitle'] }}</p>
        </div>
    </section>

    <div class="container-page relative z-10 -mt-20 grid gap-8 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <div class="card overflow-hidden">
                {{-- Phase indicator --}}
                <div class="grid grid-cols-3 border-b border-ink-100">
                    @foreach ($steps as $number => $meta)
                        <div @class(['relative px-4 py-4 text-center text-xs font-semibold sm:text-sm', 'text-ink-900' => $number <= $step, 'text-ink-400' => $number > $step])>
                            <span class="hidden sm:inline">{{ $number }}. </span>{{ $meta['title'] }}
                            <span @class(['absolute inset-x-0 bottom-0 h-1', 'bg-lime-accent' => $number < $step, 'bg-brand-600' => $number === $step])></span>
                        </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('profile.store', $step) }}" class="space-y-6 p-6 sm:p-8" novalidate>
                    @csrf

                    @if ($step === 1)
                        @include('profile.partials.about')
                    @elseif ($step === 2)
                        @include('profile.partials.experience')
                    @else
                        @include('profile.partials.alerts')
                        @guest
                            <div class="rounded-2xl border border-brand-100 bg-brand-50/60 p-5" data-reveal-scope>
                                <label class="flex gap-3 text-sm font-semibold text-ink-900">
                                    <input type="checkbox" name="create_account" value="1" class="mt-0.5 size-4 shrink-0 accent-brand-600" data-reveal="#account-password" @checked(old('create_account'))>
                                    <span>Save my details for next time <span class="block text-xs font-normal text-ink-500">Create a free account and apply to other jobs in one click.</span></span>
                                </label>
                                <div id="account-password" @class(['mt-4', 'hidden' => ! old('create_account')])>
                                    <label for="password" class="field-label">Choose a password</label>
                                    <input id="password" name="password" type="password" class="field" autocomplete="new-password">
                                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                                @error('create_account')<p class="field-error">{{ $message }} <a href="{{ route('login', ['return' => url()->current()]) }}" class="underline">Sign in</a></p>@enderror
                            </div>
                        @endguest
                        <div class="space-y-3 rounded-2xl bg-ink-50 p-5 text-sm">
                            <label class="flex gap-3">
                                <input type="checkbox" name="privacy" value="1" class="mt-0.5 size-4 shrink-0 accent-brand-600" required>
                                <span>I’ve read the <a href="{{ route('privacy') }}" target="_blank" class="font-semibold text-brand-600 underline">privacy policy</a>. My profile is stored by {{ config('app.name') }} and @if ($job)<strong>is not sent to {{ $job->company }}</strong> — I’ll apply on their site next.@else is used only for job alerts.@endif</span>
                            </label>
                            @error('privacy')<p class="field-error">Please confirm you’ve read the privacy policy.</p>@enderror
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-4 border-t border-ink-100 pt-6">
                        @if ($step > 1)
                            <a href="{{ route('profile.step', $step - 1) }}" class="text-sm font-semibold text-ink-500 hover:text-ink-900">← Back</a>
                        @else
                            <span></span>
                        @endif
                        <button type="submit" class="btn-primary px-8 py-3 text-base">
                            {{ $step < count($steps) ? 'Continue →' : ($job ? 'Save & continue to '.$job->company.' →' : 'Create my alerts →') }}
                        </button>
                    </div>
                </form>
            </div>

            <div class="mt-10">
                <x-ad-slot placement="in-article" />
            </div>
        </div>

        <aside class="space-y-6 lg:col-span-4">
            @if ($job)
                <div class="card p-5">
                    <p class="text-xs font-bold tracking-wider text-ink-400 uppercase">You’re heading to</p>
                    <div class="mt-3 flex items-center gap-4">
                        <x-company-logo :job="$job" />
                        <div class="min-w-0">
                            <p class="truncate font-display font-bold">{{ $job->title }}</p>
                            <p class="truncate text-sm text-ink-500">{{ $job->company }}</p>
                        </div>
                    </div>
                </div>
            @endif
            <div class="card p-6">
                <p class="font-display text-lg font-bold">Why build a profile?</p>
                <ul class="mt-4 space-y-3 text-sm text-ink-600">
                    <li class="flex gap-3"><span class="text-lg">⚡</span> New matching jobs the morning they’re posted</li>
                    <li class="flex gap-3"><span class="text-lg">🎯</span> Matched on your skills, not just a keyword</li>
                    <li class="flex gap-3"><span class="text-lg">🔒</span> Never sold. Unsubscribe in one click.</li>
                </ul>
            </div>
            <div class="lg:sticky lg:top-24"><x-ad-slot placement="rectangle" /></div>
        </aside>
    </div>
</x-layout>
