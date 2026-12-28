{{-- Everyone's totals for one day. A name opens that person's whole day. --}}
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
                <div class="card">
                    <div class="card-header">
                        <h5>{{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</h5>
                        <span class="f-light">Click a name to see everything they did that day.</span>
                    </div>

                    <div class="card-body">
                        @include('reports::daily._filters')

                        <div class="table-responsive">
                            <table class="table table-hover table-striped align-middle">
                                <thead>
                                    <tr>
                                        @foreach($definition['columns'] as $key => $column)
                                        <th class="{{ ($column['numeric'] ?? false) ? 'text-end' : '' }}">
                                            <a class="text-dark" href="{{ route('reports.daily-activity', ['date' => $date, 'sort' => $key]) }}">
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
                                        <td class="{{ ($column['numeric'] ?? false) ? 'text-end' : '' }}">
                                            @if($key === 'name')
                                                <a class="fw-bold" href="{{ route('reports.daily-activity', ['user_id' => $row['id'], 'date' => $date]) }}">{{ $row['name'] }}</a>
                                            @elseif($row[$key] === null)
                                                <span class="f-light">—</span>
                                            @elseif($column['money'] ?? false)
                                                {{ \App\Core\Support\Money::format($row[$key], 2) }}
                                            @else
                                                {{ $row[$key] }}
                                            @endif
                                        </td>
                                        @endforeach
                                    </tr>
                                    @empty
                                    <tr>
                                        <td class="text-center py-4" colspan="{{ count($definition['columns']) }}">No active MR or telecaller yet.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @include('partials.pagination', ['paginator' => $rows, 'noun' => 'person'])
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
