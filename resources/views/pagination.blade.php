@if ($paginator->hasPages())
<nav class="pagination" role="navigation">
    @if ($paginator->onFirstPage())<span class="badge warn">&larr;</span>@else<a class="btn small" href="{{ $paginator->previousPageUrl() }}">&larr; {{ __('Previous') }}</a>@endif
    <span>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())<a class="btn small" href="{{ $paginator->nextPageUrl() }}">{{ __('Next') }} &rarr;</a>@else<span class="badge warn">&rarr;</span>@endif
</nav>
@endif
