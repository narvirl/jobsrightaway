@props(['title', 'subtitle' => null])

<x-layout :title="$title" robots="noindex, follow" :ads="false">
    <div class="container-page grid grid-cols-1 min-h-[calc(100vh-68px)] items-stretch gap-0 py-10 lg:grid-cols-2 lg:py-14">
        <aside class="relative hidden overflow-hidden rounded-l-[2rem] bg-ink-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="bg-grid absolute inset-0"></div>
            <div class="animate-float absolute -top-24 -left-24 size-96 rounded-full bg-brand-600/40 blur-[100px]"></div>
            <div class="animate-float absolute -right-20 -bottom-20 size-80 rounded-full bg-lime-accent/20 blur-[100px] [animation-delay:-4s]"></div>
            <p class="relative font-display text-xl font-extrabold">jobs<span class="text-lime-accent">right</span>away</p>
            <div class="relative">
                <h2 class="text-4xl leading-tight font-extrabold">Apply in one click.<br><span class="text-gradient">Every time.</span></h2>
                <ul class="mt-8 space-y-4 text-white/75">
                    <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-lime-accent text-xs text-ink-900">✓</span> Save your profile once, skip the forms after that</li>
                    <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-lime-accent text-xs text-ink-900">✓</span> Bookmark jobs and come back to them on any device</li>
                    <li class="flex gap-3"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-lime-accent text-xs text-ink-900">✓</span> Daily or weekly alerts matched to your skills</li>
                </ul>
            </div>
            <p class="relative text-sm text-white/40">Free for job seekers. Always.</p>
        </aside>

        <div class="card flex items-center justify-center p-6 sm:p-12 lg:rounded-l-none lg:rounded-r-[2rem]">
            <div class="w-full max-w-md">
                <h1 class="text-3xl font-extrabold">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-2 text-ink-500">{{ $subtitle }}</p>
                @endif
                <div class="mt-8">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</x-layout>
