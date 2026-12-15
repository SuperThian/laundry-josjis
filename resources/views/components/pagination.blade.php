@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 px-1 py-3 text-sm" role="navigation" aria-label="Pagination">
        <p class="hidden text-xs text-muted sm:block">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</p>
        <div class="flex flex-1 items-center justify-end gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn-outline btn-sm opacity-40">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn-outline btn-sm">Sebelumnya</a>
            @endif
            <span class="px-2 text-xs text-muted">Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn-outline btn-sm">Berikutnya</a>
            @else
                <span class="btn-outline btn-sm opacity-40">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
