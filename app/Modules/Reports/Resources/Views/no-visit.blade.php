{{--
    Active clients with no visit and no call in the last 30 days. Assign is the
    client list's own: same modal, scripts, route and permission.
--}}
@extends('layouts.master')

@section('title', $definition['title'])

@php
    // The rows-per-page choice survives a filter or a sort; Reset clears it.
    $pageSize = request()->filled('per_page') ? ['per_page' => $rows->perPage()] : [];
    $canAssign = auth()->user()->can('persons.update');
    // A refused Assign comes back with its clients still ticked.
    $tickedIds = $errors->bulkAssign->any() ? (array) old('ids') : [];
@endphp

@section('content')
<div class="page-body">
    <div class="container-fluid">

        <div class="page-title">
            <div class="row">
                <div class="col-6"><h3>{{ $definition['title'] }}</h3></div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reports</a></li>
                        <li class="breadcrumb-item active">{{ $definition['title'] }}</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                @include('partials.flash')

                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <h5>{{ $definition['title'] }}</h5>
                            <span class="f-light">{{ $definition['blurb'] }}</span>
                        </div>
                        @can('reports.export')
                            @include('partials.export-menu', ['route' => 'reports.no-visit.export', 'label' => 'Download'])
                        @endcan
                    </div>

                    <div class="card-body">
                        {{-- The client list's own search and assignee filters. --}}
                        <form class="filter-bar" method="GET" action="{{ route('reports.no-visit') }}">
                            <div class="row g-2 align-items-center">
                                <div class="col-md">
                                    <input class="form-control @error('search') is-invalid @enderror" type="search" name="search"
                                           value="{{ $filters['search'] ?? '' }}" maxlength="100" aria-label="Search clients"
                                           placeholder="Search name, mobile, email, area, city, state or pincode">
                                    @error('search')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                @foreach([
                                    ['assigned_mr_id', 'All MRs', $mrOptions],
                                    ['assigned_telecaller_id', 'All telecallers', $telecallerOptions],
                                ] as [$field, $everyone, $options])
                                <div class="col-md-2">
                                    <select class="form-select @error($field) is-invalid @enderror" name="{{ $field }}" aria-label="{{ $everyone }}">
                                        <option value="">{{ $everyone }}</option>
                                        @foreach($options as $option)
                                        <option value="{{ $option->id }}" @selected(($filters[$field] ?? '') === (string) $option->id)>{{ $option->name }}</option>
                                        @endforeach
                                    </select>
                                    @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                @endforeach
                                @if($sort !== '')
                                <input type="hidden" name="sort" value="{{ $sort }}">
                                @endif
                                @if($pageSize !== [])
                                <input type="hidden" name="per_page" value="{{ $rows->perPage() }}">
                                @endif
                                <div class="col-md-auto">
                                    <div class="filter-actions">
                                        <button class="btn btn-outline-primary px-3" type="submit">
                                            <i data-feather="search"></i> Filter
                                        </button>
                                        <a class="btn btn-light px-3" href="{{ route('reports.no-visit') }}">Reset</a>
                                        @if($canAssign)
                                        <button class="btn btn-primary px-3 js-needs-clients" type="button" id="bulk-assign-btn"
                                                data-bs-toggle="modal" data-bs-target="#bulk-assign-modal" disabled>
                                            <i data-feather="user-check"></i> Assign (<span class="js-client-count">0</span>)
                                        </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-hover table-striped align-middle">
                                <thead>
                                    <tr>
                                        @if($canAssign)
                                        <th style="width: 1%">
                                            <input class="form-check-input" id="select-all-clients" type="checkbox"
                                                   title="Select all on this page" aria-label="Select all clients on this page">
                                        </th>
                                        @endif
                                        @foreach($definition['columns'] as $key => $column)
                                        <th>
                                            <a class="text-dark" href="{{ route('reports.no-visit', $filters + ['sort' => $key] + $pageSize) }}">
                                                {{ $column['label'] }}
                                                @if($sort === $key)
                                                    <i data-feather="chevron-down" style="width:14px;height:14px"></i>
                                                @endif
                                            </a>
                                        </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($rows as $row)
                                    <tr>
                                        @if($canAssign)
                                        <td>
                                            <input class="form-check-input js-client-check" type="checkbox" value="{{ $row['id'] }}"
                                                   aria-label="Select {{ $row['name'] }}" @checked(in_array($row['id'], $tickedIds))>
                                        </td>
                                        @endif
                                        @foreach($definition['columns'] as $key => $column)
                                        <td>
                                            @if($key !== 'name')
                                                {{ $row[$key] ?? '—' }}
                                            @elseif(auth()->user()->can('persons.view'))
                                                <a class="fw-bold" href="{{ route('clients.show', $row['id']) }}">{{ $row['name'] }}</a>
                                            @else
                                                <span class="fw-bold">{{ $row['name'] }}</span>
                                            @endif
                                        </td>
                                        @endforeach
                                    </tr>
                                    @empty
                                    <tr>
                                        <td class="text-center py-4" colspan="{{ count($definition['columns']) + ($canAssign ? 1 : 0) }}">{{ $filters === [] ? 'Every active client was visited or called in the last 30 days.' : 'No clients match these filters.' }}</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @include('partials.pagination', ['paginator' => $rows, 'noun' => 'client', 'perPageOptions' => $perPageOptions])
                    </div>
                </div>
            </div>
        </div>

    </div>

    @if($canAssign)
    @include('persons::partials.bulk-assign-modal')
    @endif
</div>
@endsection

@section('scripts')
    @if($canAssign)
    @include('persons::partials.selection-script')
    @include('persons::partials.bulk-assign-script')
    @endif
@endsection
