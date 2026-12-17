@if($paginator->hasPages())
<nav class="pagination" aria-label="Phân trang">
    @if(!$paginator->onFirstPage())<a class="button outline small" href="{{ $paginator->previousPageUrl() }}">Trang trước</a>@endif
    <span>Trang {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
    @if($paginator->hasMorePages())<a class="button outline small" href="{{ $paginator->nextPageUrl() }}">Trang sau</a>@endif
</nav>
@endif
