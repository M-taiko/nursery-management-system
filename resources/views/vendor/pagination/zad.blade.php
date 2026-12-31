@if ($paginator->hasPages())
    @php
        $window = $paginator->getUrlRange(max(1, $paginator->currentPage() - 1), min($paginator->lastPage(), $paginator->currentPage() + 1));
    @endphp
    <div class="z-paginator">
        <span>{{ __('عرض :from–:to من :total', [
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
            'total' => $paginator->total(),
        ]) }}</span>
        <div class="z-pager">
            {{-- RTL: "previous" sits on the right with a right-pointing chevron --}}
            @if ($paginator->previousPageUrl())
                <button type="button" aria-label="السابق" onclick="location.href='{{ $paginator->previousPageUrl() }}'"><i class="pi pi-angle-right"></i></button>
            @else
                <button type="button" aria-label="السابق" disabled><i class="pi pi-angle-right"></i></button>
            @endif

            @foreach ($window as $page => $url)
                <button type="button" @class(['is-active' => $page === $paginator->currentPage()]) onclick="location.href='{{ $url }}'">{{ $page }}</button>
            @endforeach

            @if ($paginator->lastPage() > $paginator->currentPage() + 1)
                <button type="button" aria-label="الأخيرة" onclick="location.href='{{ $paginator->url($paginator->lastPage()) }}'">…</button>
            @endif

            @if ($paginator->nextPageUrl())
                <button type="button" aria-label="التالي" onclick="location.href='{{ $paginator->nextPageUrl() }}'"><i class="pi pi-angle-left"></i></button>
            @else
                <button type="button" aria-label="التالي" disabled><i class="pi pi-angle-left"></i></button>
            @endif
        </div>
    </div>
@endif
