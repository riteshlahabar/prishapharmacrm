{{-- The lines on one visit or call, each with its own total. --}}
@forelse($lines as $line)
    <div>
        {{ $line->productName() }} × {{ $line->box_qty }}
        <span class="f-light">({{ \App\Core\Support\Money::format($line->lineTotal(), 2) }})</span>
        @if($line->product_id === null)
            <span class="badge badge-light-primary">Custom</span>
        @endif
    </div>
@empty
    <span class="f-light">—</span>
@endforelse
