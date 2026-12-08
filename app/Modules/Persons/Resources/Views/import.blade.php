{{-- Clients from a .csv, .xlsx or .xls file. The card is shared (partials.import-card). --}}
@extends('layouts.master')

@section('title', 'Import Clients')

@section('content')
<div class="page-body">
    <div class="container-fluid">

        <div class="page-title">
            <div class="row">
                <div class="col-6"><h3>Import Clients</h3></div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item">Masters</li>
                        <li class="breadcrumb-item"><a href="{{ route('clients.index') }}">Clients</a></li>
                        <li class="breadcrumb-item active">Import</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                @include('partials.flash')

                @include('partials.import-card', [
                    'noun' => 'client',
                    'keyColumn' => 'mobile',
                    // The mobile is optional, so a row may not carry one — and
                    // then there is nothing to match it on (import-export.md).
                    'keyNote' => 'The mobile is optional. A row without one cannot be matched, '
                        .'so it is added as a new client each time the file is imported.',
                    'postRoute' => route('clients.import'),
                    'templateUrl' => fn (string $format) => route('clients.import.template', ['format' => $format]),
                    'backRoute' => route('clients.index'),
                    'columns' => $columns,
                    'required' => $required,
                    'report' => $report,
                ])
            </div>
        </div>

    </div>
</div>
@endsection
