{{-- One person's whole day. The body depends on the role: an MR has a shift
     and visits, a telecaller has calls and messages. --}}
@extends('layouts.master')

@section('title', $day['person']->name.' — '.$definition['title'])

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
                        <li class="breadcrumb-item"><a href="{{ route('reports.daily-activity', ['date' => $date]) }}">{{ $definition['title'] }}</a></li>
                        <li class="breadcrumb-item active">{{ $day['person']->name }}</li>
                    </ol>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-header">
                        <h5>{{ $day['person']->name }}</h5>
                        <span class="f-light">
                            {{ $day['person']->roleLabel() }} · {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}
                        </span>
                    </div>

                    <div class="card-body">
                        @include('reports::daily._filters')
                        @include($day['person']->isMr() ? 'reports::daily._mr' : 'reports::daily._telecaller')
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
