{{-- Active clients with no visit and no call in the last 30 days. --}}
@extends('layouts.master')

@section('title', $definition['title'])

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
                        <div class="table-responsive">
                            <table class="table table-hover table-striped align-middle">
                                <thead>
                                    <tr>
                                        @foreach($definition['columns'] as $key => $column)
                                        <th>
                                            <a class="text-dark" href="{{ route('reports.no-visit', ['sort' => $key]) }}">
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
                                        <td class="text-center py-4" colspan="{{ count($definition['columns']) }}">Every active client was visited or called in the last 30 days.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @include('partials.pagination', ['paginator' => $rows, 'noun' => 'client'])
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
