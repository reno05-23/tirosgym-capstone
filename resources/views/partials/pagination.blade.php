{{-- Navigasi halaman (dipanggil lewat $rows->links('partials.pagination')) --}}
@if ($paginator->total() > 0)
    @php
        $cur  = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = array_unique(array_merge([1, $last], range(max(1, $cur - 2), min($last, $cur + 2))));
        sort($pages);
    @endphp
    <div class="pager no-print">
        <div class="pager-info">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</div>
        @if ($paginator->hasPages())
            <nav aria-label="Halaman data">
                <ul class="pager-list">
                    <li>
                        @if ($paginator->onFirstPage())
                            <span class="pg disabled" aria-disabled="true" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></span>
                        @else
                            <a class="pg" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></a>
                        @endif
                    </li>
                    @php $prev = 0; @endphp
                    @foreach ($pages as $p)
                        @if ($p - $prev > 1)
                            <li><span class="pg gap" aria-hidden="true">…</span></li>
                        @endif
                        <li>
                            @if ($p === $cur)
                                <span class="pg active" aria-current="page">{{ $p }}</span>
                            @else
                                <a class="pg" href="{{ $paginator->url($p) }}" aria-label="Halaman {{ $p }}">{{ $p }}</a>
                            @endif
                        </li>
                        @php $prev = $p; @endphp
                    @endforeach
                    <li>
                        @if ($paginator->hasMorePages())
                            <a class="pg" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></a>
                        @else
                            <span class="pg disabled" aria-disabled="true" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></span>
                        @endif
                    </li>
                </ul>
            </nav>
        @endif
    </div>
@endif
