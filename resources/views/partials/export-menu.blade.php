{{--
    The export button on a list: one dropdown, the three formats.

        @include('partials.export-menu', ['route' => 'clients.export'])

    The **current query string is carried through**, so the file is the rows
    the filters are showing and not the whole table — the one rule that keeps
    an export honest. `format` is replaced rather than appended, so switching
    format on an already-exported view does not stack two of them.

    Optional: $label (default "Export"), $class (default .btn-light).
--}}
@php
    $query = collect(request()->query())->except('format', 'page')->all();
@endphp
<div class="btn-group">
    <button class="btn {{ $class ?? 'btn-light' }} dropdown-toggle" type="button"
            data-bs-toggle="dropdown" aria-expanded="false">
        <i data-feather="download"></i> {{ $label ?? 'Export' }}
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        @foreach(App\Core\Support\Sheet\SheetFormat::cases() as $format)
        <li>
            <a class="dropdown-item" href="{{ route($route, $query + ['format' => $format->value]) }}">
                {{ $format->label() }}
            </a>
        </li>
        @endforeach
    </ul>
</div>
