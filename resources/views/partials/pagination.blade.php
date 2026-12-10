@if ($paginator->hasPages())
    <nav class="mt-10 flex items-center justify-between gap-4" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn-ghost opacity-40">← Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-ghost">← Previous</a>
        @endif

        <div class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-ink-400">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="grid size-10 place-items-center rounded-full bg-ink-900 text-sm font-semibold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="grid size-10 place-items-center rounded-full text-sm font-medium text-ink-600 hover:bg-white hover:shadow-soft">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </div>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-dark">Next →</a>
        @else
            <span class="btn-ghost opacity-40">Next →</span>
        @endif
    </nav>
@endif
