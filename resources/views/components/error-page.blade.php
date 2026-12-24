@props(['title', 'message'])

<x-layout :title="$title" robots="noindex, follow" :ads="false">
    <section class="container-page py-16 text-center sm:py-24">
        <h1 class="text-4xl font-extrabold sm:text-5xl">{{ $title }}</h1>
        <p class="mx-auto mt-4 max-w-lg text-lg text-ink-500">{{ $message }}</p>
        <form action="{{ route('jobs.index') }}" method="GET" role="search" class="mx-auto mt-8 flex max-w-lg flex-col gap-3 sm:flex-row">
            <label class="min-w-0 flex-1">
                <span class="sr-only">Job title, skill or company</span>
                <input name="q" type="search" placeholder="Job title, skill or company" class="field">
            </label>
            <button class="btn-primary px-7 py-3">Search jobs</button>
        </form>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn-ghost">Home page</a>
            <a href="{{ route('jobs.index') }}" class="btn-ghost">All jobs</a>
            <a href="{{ route('contact') }}" class="btn-ghost">Contact us</a>
        </div>
    </section>
</x-layout>
