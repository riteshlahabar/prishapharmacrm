{{-- Products from a .csv, .xlsx or .xls file. The card is shared (partials.import-card). --}}
@extends('layouts.master')

@section('title', 'Import Products')

@section('content')
<div class="page-body">
    <div class="container-fluid">

        <div class="page-title">
            <div class="row">
                <div class="col-6"><h3>Import Products</h3></div>
                <div class="col-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i data-feather="home"></i></a></li>
                        <li class="breadcrumb-item">Masters</li>
                        <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
                        <li class="breadcrumb-item active">Import</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                @include('partials.flash')

                @include('partials.import-card', [
                    'noun' => 'product',
                    'keyColumn' => 'name',
                    'postRoute' => route('products.import'),
                    'templateUrl' => fn (string $format) => route('products.import.template', ['format' => $format]),
                    'backRoute' => route('products.index'),
                    'columns' => $columns,
                    'required' => $required,
                    'report' => $report,
                ])
            </div>
        </div>

    </div>
</div>
@endsection
