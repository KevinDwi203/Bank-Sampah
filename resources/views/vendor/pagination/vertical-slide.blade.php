@if ($paginator->hasPages())
    <div class="vertical-pagination-wrapper">
        <nav class="vertical-pagination" role="navigation" aria-label="Navigasi Halaman" data-current-page="{{ $paginator->currentPage() }}" data-last-page="{{ $paginator->lastPage() }}">
            {{-- Tombol Panah Atas (Chevron Kiri / Previous) --}}
            @if ($paginator->onFirstPage())
                <span class="v-page-btn v-page-prev disabled" aria-disabled="true" aria-label="Halaman Sebelumnya" title="Halaman Pertama">
                    <svg viewBox="0 0 24 24" class="v-chevron-icon" aria-hidden="true">
                        <path d="M15 19l-7-7 7-7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="v-page-btn v-page-prev" rel="prev" aria-label="Halaman Sebelumnya" title="Halaman Sebelumnya" data-direction="prev">
                    <svg viewBox="0 0 24 24" class="v-chevron-icon" aria-hidden="true">
                        <path d="M15 19l-7-7 7-7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            @endif

            {{-- Nomor Halaman Aktif di Bagian Tengah --}}
            <div class="v-page-indicator" title="Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}">
                <span class="v-page-current">{{ $paginator->currentPage() }}</span>
            </div>

            {{-- Tombol Panah Bawah (Chevron Kanan / Next) --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="v-page-btn v-page-next" rel="next" aria-label="Halaman Berikutnya" title="Halaman Berikutnya" data-direction="next">
                    <svg viewBox="0 0 24 24" class="v-chevron-icon" aria-hidden="true">
                        <path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            @else
                <span class="v-page-btn v-page-next disabled" aria-disabled="true" aria-label="Halaman Berikutnya" title="Halaman Terakhir">
                    <svg viewBox="0 0 24 24" class="v-chevron-icon" aria-hidden="true">
                        <path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
            @endif
        </nav>
    </div>
@endif
