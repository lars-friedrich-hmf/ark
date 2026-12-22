@if ($paginator->hasPages())
    <nav aria-label="{{ __('ark.search.pagination') }}" class="mt-6 flex flex-wrap items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span></span>
        @else
            <a class="button button-quiet" rel="prev" href="{{ $paginator->previousPageUrl() }}">← {{ __('ark.search.previous') }}</a>
        @endif
        <span class="text-sm text-muted">{{ __('ark.search.page_of', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>
        @if ($paginator->hasMorePages())
            <a class="button button-quiet" rel="next" href="{{ $paginator->nextPageUrl() }}">{{ __('ark.search.next') }} →</a>
        @else
            <span></span>
        @endif
    </nav>
@endif
