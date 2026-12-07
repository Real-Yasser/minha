@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
<h1>{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</h1>
<div class="card">
    <p>{{ __('Applications you are tracking') }}: <strong>{{ $applicationsCount }}</strong></p>
</div>
@endsection
