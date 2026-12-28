{{--
    The client book — doctors, hospitals, medical stores and whatever other
    types the master holds. Filters cover type, both assignees and
    status. "Client" is the panel's word for what the code calls a person
    (docs/modules/persons.md).
--}}
@extends('layouts.master')

@section('title', 'Clients')

@php
    // A refused Assign comes back with its clients still ticked.
    $tickedIds = $errors->bulkAssign->any() ? (array) old('ids') : [];
@endphp

@section('content')
<div class="page-body">
    <div class="container-fluid">

        <div class="page-title">
            <div class="row">
                <div class="col-6"><h3>Clients</h3></div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item">Masters</li>
                        <li class="breadcrumb-item active">Clients</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                @include('partials.flash')

                <div class="card">
                    <div class="card-header">
                        <div class="card-toolbar">
                            <div>
                                <h5>Clients</h5>
                                <span class="f-light">
                                    {{ $clients->total() }} client(s) on record
                                    {{-- "in your regions" — region retired --}}
                                </span>
                            </div>
                            <div class="card-toolbar-actions">
                                @can('client_types.view')
                                <a class="btn btn-light" href="{{ route('client-types.index') }}">
                                    <i data-feather="tag"></i> Client Types
                                </a>
                                @endcan
                                @can('persons.import')
                                <a class="btn btn-light" href="{{ route('clients.import.form') }}">
                                    <i data-feather="upload"></i> Import
                                </a>
                                @endcan
                                @can('persons.export')
                                @include('partials.export-menu', ['route' => 'clients.export'])
                                @endcan
                                @can('persons.create')
                                <a class="btn btn-primary" href="{{ route('clients.create') }}">
                                    <i data-feather="plus"></i> Add Client
                                </a>
                                @endcan
                            </div>
                        </div>
                    </div>

                    <div class="card-body">
                        @include('persons::partials.filters')

                        @can('persons.delete')
                        {{-- Filled by the row checkboxes through their form="" attribute. --}}
                        <form id="clients-bulk-delete" method="POST" action="{{ route('clients.bulk-destroy') }}" class="d-none">
                            @csrf @method('DELETE')
                        </form>
                        @endcan

                        <div class="table-responsive">
                            <table class="table table-hover table-striped align-middle">
                                <thead>
                                    <tr>
                                        @canany(['persons.update', 'persons.delete'])
                                        <th style="width: 1%">
                                            <input class="form-check-input" id="select-all-clients" type="checkbox"
                                                   title="Select all on this page" aria-label="Select all clients on this page">
                                        </th>
                                        @endcanany
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Mobile</th>
                                        <th>City</th>{{-- state + pincode below it --}}
                                        {{-- <th>Region</th> region retired --}}
                                        <th>MR</th>
                                        <th>Telecaller</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($clients as $person)
                                    <tr>
                                        @canany(['persons.update', 'persons.delete'])
                                        <td>
                                            <input class="form-check-input js-client-check" type="checkbox" name="ids[]"
                                                   value="{{ $person->id }}" form="clients-bulk-delete"
                                                   aria-label="Select {{ $person->name }}"
                                                   @checked(in_array($person->id, $tickedIds))>
                                        </td>
                                        @endcanany
                                        <td>
                                            <a class="fw-bold" href="{{ route('clients.show', $person->id) }}">{{ $person->name }}</a>
                                            @if($person->specialization)
                                                <div class="f-light">{{ $person->specialization }}</div>
                                            @endif
                                        </td>
                                        <td><span class="badge {{ $person->typeBadgeClass() }}">{{ $person->typeLabel() }}</span></td>
                                        <td>
                                            {{ $person->mobile ?? '—' }}
                                            @foreach($person->otherNumbers() as $number)
                                                <div class="f-light">{{ $number }}</div>
                                            @endforeach
                                        </td>
                                        <td>
                                            {{ $person->city ?? '—' }}
                                            @if($person->state || $person->pincode)
                                                <div class="f-light">{{ trim($person->state.' '.$person->pincode) }}</div>
                                            @endif
                                        </td>
                                        {{-- Region cell, retired with region
                                        <td>
                                            @if($person->region)
                                                <span class="badge badge-light-primary">{{ $person->region->code }}</span>
                                            @else
                                                <span class="f-light">—</span>
                                            @endif
                                        </td>
                                        --}}
                                        <td>{{ $person->assignedMr?->name ?? '—' }}</td>
                                        <td>{{ $person->assignedTelecaller?->name ?? '—' }}</td>
                                        <td>
                                            <span class="badge {{ $person->is_active ? 'badge-light-success' : 'badge-light-danger' }}">
                                                {{ $person->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="table-actions">
                                                <a class="btn btn-link btn-icon btn-sm" title="View"
                                                   href="{{ route('clients.show', $person->id) }}"><i data-feather="eye"></i></a>
                                                @can('persons.update')
                                                <a class="btn btn-link btn-icon btn-sm" title="Edit"
                                                   href="{{ route('clients.edit', $person->id) }}"><i data-feather="edit-2"></i></a>
                                                <form class="d-inline" method="POST" action="{{ route('clients.toggle', $person->id) }}">
                                                    @csrf @method('PATCH')
                                                    <button class="btn btn-link btn-icon btn-sm" type="submit"
                                                            title="{{ $person->is_active ? 'Deactivate' : 'Activate' }}">
                                                        <i data-feather="{{ $person->is_active ? 'toggle-right' : 'toggle-left' }}"></i>
                                                    </button>
                                                </form>
                                                @endcan
                                                @can('persons.delete')
                                                <form class="d-inline" method="POST" action="{{ route('clients.destroy', $person->id) }}"
                                                      onsubmit="return confirm('Delete {{ $person->name }}?');">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-link btn-icon btn-icon-danger btn-sm" type="submit" title="Delete">
                                                        <i data-feather="trash-2"></i>
                                                    </button>
                                                </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td class="text-center py-4" colspan="{{ auth()->user()->canAny(['persons.update', 'persons.delete']) ? 9 : 8 }}">No clients match these filters.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @include('partials.pagination', ['paginator' => $clients, 'noun' => 'client', 'perPageOptions' => $perPageOptions])
                    </div>
                </div>
            </div>
        </div>

    </div>

    @can('persons.update')
    @include('persons::partials.bulk-assign-modal')
    @endcan
</div>
@endsection

@section('scripts')
    @canany(['persons.update', 'persons.delete'])
    @include('persons::partials.selection-script')
    @endcanany
    @can('persons.update')
    @include('persons::partials.bulk-assign-script')
    @endcan
    @can('persons.delete')
    @include('persons::partials.bulk-delete-script')
    @endcan
@endsection
