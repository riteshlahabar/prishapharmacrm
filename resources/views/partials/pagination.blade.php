{{--
    The row under a table: how many rows the viewer is looking at on the left,
    the pager on the right, stacked on a phone (.table-foot in prisha.css).

        @include('partials.pagination', ['paginator' => $clients, 'noun' => 'client'])

    Pass `perPageOptions` (e.g. [20, 50, 100]) to add a "Show N per page"
    dropdown; the controller must read and whitelist `per_page` itself.

    `withQueryString()` is the point of having this in one place: without it
    page 2 of a filtered list drops every filter, and eight index views each
    had their own bare `->links()` call to forget it in.
--}}
@php
    $noun = $noun ?? 'row';
    $total = $paginator->total();
@endphp

<div class="table-foot">
    <div class="d-flex flex-wrap align-items-center gap-3">
        <span class="pagination-summary">
            @if ($total > 0)
                Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}
                of {{ number_format($total) }} {{ \Illuminate\Support\Str::plural($noun, $total) }}
            @else
                No {{ \Illuminate\Support\Str::plural($noun) }} to show
            @endif
        </span>

        @isset($perPageOptions)
            @include('partials.per-page')
        @endisset
    </div>

    {{ $paginator->withQueryString()->links() }}
</div>
