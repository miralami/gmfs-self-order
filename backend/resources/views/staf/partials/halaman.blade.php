{{-- Navigasi halaman sederhana. $paginator: LengthAwarePaginator. --}}
@if ($paginator->hasPages())
    <nav class="row row-fold row-center mt" aria-label="Halaman">
        @if ($paginator->onFirstPage())
            <span class="btn btn-ghost btn-sm" aria-disabled="true">‹ Sebelumnya</span>
        @else
            <a class="btn btn-ghost btn-sm" href="{{ $paginator->previousPageUrl() }}">‹ Sebelumnya</a>
        @endif
        <span class="small muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn btn-ghost btn-sm" href="{{ $paginator->nextPageUrl() }}">Berikutnya ›</a>
        @else
            <span class="btn btn-ghost btn-sm" aria-disabled="true">Berikutnya ›</span>
        @endif
    </nav>
@endif
