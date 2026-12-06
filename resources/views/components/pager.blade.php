@props(['items'])
@if($items->hasPages())<nav class="pager" aria-label="Pagination">
    @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">← Previous</a>@endif
    <span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span>
    @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Next →</a>@endif
</nav>@endif
