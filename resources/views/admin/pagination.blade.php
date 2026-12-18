<div class="split pagination">
    <span>Showing {{ $items->firstItem()??0 }}–{{ $items->lastItem()??0 }} of {{ number_format($items->total()) }}</span>
    @if($items->hasPages())
        <div class="inline">
        @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">←</a>@endif
        @foreach(range(max(1,$items->currentPage()-2),min($items->lastPage(),$items->currentPage()+2)) as $i)
        <a href="{{ $items->url($i) }}" class="{{ $i===$items->currentPage()?'badge':'' }}">{{ $i }}</a>
        @endforeach
        @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">→</a>@endif
        </div>
    @endif
</div>
