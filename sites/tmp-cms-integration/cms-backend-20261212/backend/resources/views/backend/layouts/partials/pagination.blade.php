@if ($paginator->hasPages())
    <nav class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
        <div class="small text-muted font-monospace" style="font-size: 12px;">
            Trang <strong>{{ $paginator->currentPage() }}</strong> / {{ $paginator->lastPage() }} (Tổng {{ $paginator->total() }})
        </div>
        <ul class="pagination pagination-sm mb-0 flex-wrap">
            {{-- Nút trang trước --}}
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true"><span class="page-link">&laquo;</span></li>
            @else
                <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo;</a></li>
            @endif

            @php
                $currentPage = $paginator->currentPage();
                $lastPage = $paginator->lastPage();
                $start = max(2, $currentPage - 1);
                $end = min($lastPage - 1, $currentPage + 1);
            @endphp

            {{-- Trang 1 luôn hiển thị --}}
            <li class="page-item {{ $currentPage == 1 ? 'active' : '' }}">
                <a class="page-link" href="{{ $paginator->url(1) }}">1</a>
            </li>

            {{-- Dấu ... nếu cách xa trang 1 --}}
            @if ($start > 2)
                <li class="page-item disabled" aria-disabled="true"><span class="page-link">…</span></li>
            @endif

            {{-- Các trang ở giữa --}}
            @for ($i = $start; $i <= $end; $i++)
                <li class="page-item {{ $i == $currentPage ? 'active' : '' }}">
                    @if ($i == $currentPage)
                        <span class="page-link">{{ $i }}</span>
                    @else
                        <a class="page-link" href="{{ $paginator->url($i) }}">{{ $i }}</a>
                    @endif
                </li>
            @endfor

            {{-- Dấu ... nếu cách xa trang cuối --}}
            @if ($end < $lastPage - 1)
                <li class="page-item disabled" aria-disabled="true"><span class="page-link">…</span></li>
            @endif

            {{-- Trang cuối luôn hiển thị nếu có trên 1 trang --}}
            @if ($lastPage > 1)
                <li class="page-item {{ $currentPage == $lastPage ? 'active' : '' }}">
                    <a class="page-link" href="{{ $paginator->url($lastPage) }}">{{ $lastPage }}</a>
                </li>
            @endif

            {{-- Nút trang kế tiếp --}}
            @if ($paginator->hasMorePages())
                <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">&raquo;</a></li>
            @else
                <li class="page-item disabled" aria-disabled="true"><span class="page-link">&raquo;</span></li>
            @endif
        </ul>
    </nav>
@endif
