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
                    'keyColumn' => 'name',
                    // An import only ever adds (import-export.md).
                    'matchNote' => 'a new name is added as a new client. A name already on record gains '
                        .'only the numbers it does not have yet; if there are none, the row is skipped as a '
                        .'duplicate. Nothing else on an existing client is ever changed.',
                    'keyNote' => 'A client can have up to 5 numbers, in the columns Mobile to Mobile 5. '
                        .'A number that belongs to another client, or a name shared by several clients, '
                        .'is reported below for you to decide and nothing is saved for that row.',
                    'templateNote' => 'It carries the headings and three sample clients, with one, three and '
                        .'five mobile numbers. Delete the samples before you import your own list.',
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
