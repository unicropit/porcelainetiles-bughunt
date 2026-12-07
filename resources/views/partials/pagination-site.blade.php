@if ($paginator->hasPages())
    <nav class="paging" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="paging__item is-disabled" aria-hidden="true">‹</span>
        @else
            <a class="paging__item" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">‹</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="paging__item is-gap">…</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="paging__item is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="paging__item" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="paging__item" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">›</a>
        @else
            <span class="paging__item is-disabled" aria-hidden="true">›</span>
        @endif
    </nav>
@endif
