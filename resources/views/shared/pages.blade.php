@if($items->hasPages())
    <nav class="line" aria-label="Results pages">
        @if($items->previousPageUrl())<a class="ce-button soft" rel="prev" href="{{ $items->previousPageUrl() }}">Previous</a>@endif
        <span>Page {{ $items->currentPage() }}</span>
        @if($items->nextPageUrl())<a class="ce-button soft" rel="next" href="{{ $items->nextPageUrl() }}">Next</a>@endif
    </nav>
@endif
