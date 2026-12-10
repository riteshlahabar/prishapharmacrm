{{--
    "Show [20] per page", for the table-foot. Included by partials/pagination
    only when a list passes `perPageOptions`; the controller decides which
    sizes are allowed and falls back to the first one for anything else.

    A GET form carrying every other query parameter as a hidden field, so a
    size change keeps the filters and starts again from page 1.
--}}
@php
    $current = (int) $paginator->perPage();
@endphp

<form class="d-flex align-items-center gap-2 mb-0" method="GET" action="{{ url()->current() }}">
    @foreach(request()->except(['page', 'per_page']) as $key => $value)
        @if(is_scalar($value))
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endif
    @endforeach

    <label class="pagination-summary text-nowrap mb-0" for="per-page">Show</label>
    <select class="form-select form-select-sm w-auto" id="per-page" name="per_page"
            onchange="this.form.submit()" aria-label="Rows per page">
        @foreach($perPageOptions as $size)
            <option value="{{ $size }}" @selected($current === (int) $size)>{{ $size }}</option>
        @endforeach
    </select>
    <span class="pagination-summary text-nowrap">per page</span>

    <noscript><button class="btn btn-light btn-sm" type="submit">Go</button></noscript>
</form>
