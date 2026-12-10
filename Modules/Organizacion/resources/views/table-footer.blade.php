<footer class="companies-table-footer">
    @if ($records->count())
        <span>Mostrando {{ $records->firstItem() }} – {{ $records->lastItem() }} de {{ $records->total() }} {{ $recordLabel }}</span>
    @else
        <span>{{ $records->total() }} {{ $recordLabel }}</span>
    @endif

    @if ($records->hasPages())
        <nav class="companies-pages" aria-label="Paginación de {{ $recordLabel }}">
            @if ($records->previousPageUrl())
                <a class="companies-control" href="{{ $records->previousPageUrl() }}" aria-label="Página anterior" rel="prev">
                    ‹
                </a>
            @else
                <button class="companies-control" type="button" aria-label="Página anterior" disabled>‹</button>
            @endif
            <span class="companies-primary" aria-current="page">{{ $records->currentPage() }}</span>
            @if ($records->nextPageUrl())
                <a class="companies-control" href="{{ $records->nextPageUrl() }}" aria-label="Página siguiente" rel="next">
                    ›
                </a>
            @else
                <button class="companies-control" type="button" aria-label="Página siguiente" disabled>›</button>
            @endif
        </nav>
    @endif
</footer>
