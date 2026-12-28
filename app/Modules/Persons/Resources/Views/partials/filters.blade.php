{{--
    The client list's filter bar, in two rows: search, type, both assignees
    and pincode, then status with the actions. The actions fill the space
    beside status: a second field there pushes them onto a third line.

    Delete Selected sits beside Reset but submits the separate bulk-delete
    form (`form="clients-bulk-delete"`) — forms cannot nest, so the button
    and the row checkboxes point at it by id.

    Assign only opens its modal (partials/bulk-assign-modal): a plain
    `type="button"`, so it can submit neither this form nor the delete one.
--}}
<form class="filter-bar" method="GET" action="{{ route('clients.index') }}">
    {{-- Keep the rows-per-page choice across a filter change; Reset clears it. --}}
    @if(request()->filled('per_page'))
        <input type="hidden" name="per_page" value="{{ $clients->perPage() }}">
    @endif
    {{-- Row 1 --}}
    <div class="row g-2 mb-2">
        <div class="col-md-4">
            <input class="form-control" type="search" name="search"
                   value="{{ $filters['search'] ?? '' }}"
                   placeholder="Search name, mobile, email, area, city, state or pincode">
        </div>
        <div class="col-md-2">
            <select class="form-select" name="type">
                <option value="">All types</option>
                @foreach($types as $type)
                    <option value="{{ $type->slug }}" @selected(($filters['type'] ?? '') === $type->slug)>
                        {{ $type->label }}
                    </option>
                @endforeach
            </select>
        </div>
        {{-- Region filter retired with region (history/2026-12-region-retired.md). --}}
        <div class="col-md-2">
            <select class="form-select" name="assigned_mr_id">
                <option value="">All MRs</option>
                @foreach($mrOptions as $mr)
                    <option value="{{ $mr->id }}" @selected((string) ($filters['assigned_mr_id'] ?? '') === (string) $mr->id)>
                        {{ $mr->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-select" name="assigned_telecaller_id">
                <option value="">All telecallers</option>
                @foreach($telecallerOptions as $telecaller)
                    <option value="{{ $telecaller->id }}" @selected((string) ($filters['assigned_telecaller_id'] ?? '') === (string) $telecaller->id)>
                        {{ $telecaller->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <input class="form-control" type="text" name="pincode" inputmode="numeric"
                   maxlength="6" value="{{ $filters['pincode'] ?? '' }}" placeholder="Pincode">
        </div>
    </div>

    {{-- Row 2 --}}
    <div class="row g-2 align-items-center">
        <div class="col-md-2">
            <select class="form-select" name="status">
                <option value="">All statuses</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active only</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive only</option>
            </select>
        </div>
        <div class="col-md-10">
            <div class="filter-actions">
                <button class="btn btn-outline-primary px-3" type="submit">
                    <i data-feather="search"></i> Filter
                </button>
                <a class="btn btn-light px-3" href="{{ route('clients.index') }}">Reset</a>
                @can('persons.update')
                <button class="btn btn-primary px-3 js-needs-clients" type="button" id="bulk-assign-btn"
                        data-bs-toggle="modal" data-bs-target="#bulk-assign-modal" disabled>
                    <i data-feather="user-check"></i> Assign (<span class="js-client-count">0</span>)
                </button>
                @endcan
                @can('persons.delete')
                <button class="btn btn-danger px-3 js-needs-clients" type="submit" form="clients-bulk-delete"
                        id="bulk-delete-btn" disabled>
                    <i data-feather="trash-2"></i> Delete Selected (<span class="js-client-count">0</span>)
                </button>
                @endcan
                <div class="form-check ms-2 d-flex align-items-center">
                    <input class="form-check-input mt-0" id="unassigned" type="checkbox" name="unassigned"
                           value="1" @checked($filters['unassigned'] ?? false)>
                    <label class="form-check-label ms-2 mb-0" for="unassigned">Missing an MR or a telecaller</label>
                </div>
            </div>
        </div>
    </div>
</form>
