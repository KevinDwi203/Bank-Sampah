@if ($paginator->hasPages())
    <div class="vertical-pagination-wrapper">
        <nav class="vertical-pagination" role="navigation" aria-label="Navigasi Halaman" data-current-page="{{ $paginator->currentPage() }}" data-last-page="{{ $paginator->lastPage() }}">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="v-page-ellipsis" aria-disabled="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="v-page-btn v-page-num active" aria-current="page" title="Halaman {{ $page }}">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="v-page-btn v-page-num" data-direction="{{ $page > $paginator->currentPage() ? 'next' : 'prev' }}" aria-label="Halaman {{ $page }}" title="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </nav>
    </div>
@endif
