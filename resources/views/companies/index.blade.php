<x-layout :title="'Companies hiring now'.($companies->currentPage() > 1 ? ' (page '.$companies->currentPage().')' : '')" :description="'See '.number_format($companies->total()).' companies with open tech roles in India and remote, updated daily, and jump straight to each company’s live jobs.'" :canonical="route('companies.index', $companies->currentPage() > 1 ? ['page' => $companies->currentPage()] : [])" :robots="$search === '' ? 'index, follow' : 'noindex, follow'">
    <section class="relative overflow-hidden bg-ink-950 pt-10 pb-20 text-white">
        <div class="bg-grid absolute inset-0"></div>
        <div class="absolute -top-32 right-0 size-96 rounded-full bg-brand-600/40 blur-[110px]"></div>
        <div class="container-page relative">
            <h1 class="text-4xl font-extrabold sm:text-5xl">Companies hiring now</h1>
            <p class="mt-2 text-white/60">{{ number_format($companies->total()) }} companies with open roles</p>
            <form action="{{ route('companies.index') }}" method="GET" class="mt-7 flex max-w-xl gap-2 rounded-full border border-white/10 bg-white/10 p-2 backdrop-blur-xl">
                <label class="flex min-w-0 flex-1 items-center gap-3 rounded-full bg-white px-5 text-ink-900">
                    <svg class="size-5 shrink-0 text-ink-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <span class="sr-only">Company name</span>
                    <input name="q" type="search" value="{{ $search }}" placeholder="Search companies" class="w-full min-w-0 bg-transparent py-3 text-sm outline-none">
                </label>
                <button class="btn-lime px-6">Search</button>
            </form>
        </div>
    </section>

    <div class="container-page relative z-10 -mt-10">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse ($companies as $row)
                @php($company = new \App\Models\JobListing(['company' => $row->company]))
                <a href="{{ route('jobs.index', ['company' => $row->company]) }}" class="card group flex flex-col p-5 transition hover:-translate-y-0.5 hover:shadow-lift">
                    <div class="flex items-center gap-3">
                        <x-company-logo :job="$company" />
                        <div class="min-w-0">
                            <p class="truncate font-display font-bold group-hover:text-brand-700">{{ $row->company }}</p>
                            <p class="text-xs text-ink-400">Last posted {{ \Illuminate\Support\Carbon::parse($row->latest_post)->diffForHumans(short: true) }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex gap-1.5">
                        <span class="chip-brand">{{ $row->total }} {{ \Illuminate\Support\Str::plural('job', $row->total) }}</span>
                        @if ($row->remote_total)
                            <span class="chip">{{ $row->remote_total }} remote</span>
                        @endif
                    </div>
                </a>
                @if ($loop->iteration % 12 === 0 && ! $loop->last)
                    <x-ad-slot placement="in-feed" class="sm:col-span-2 lg:col-span-3 xl:col-span-4" />
                @endif
            @empty
                <p class="card p-8 text-ink-500 sm:col-span-2 lg:col-span-3 xl:col-span-4">No companies match “{{ $search }}”.</p>
            @endforelse
        </div>
        {{ $companies->links('partials.pagination') }}
    </div>
</x-layout>
