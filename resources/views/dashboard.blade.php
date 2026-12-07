@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
<h1>{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</h1>
<div class="card">
    <p>{{ __('Applications you are tracking') }}: <strong>{{ $applicationsCount }}</strong></p>
</div>
<p><a class="btn" href="{{ route('applications.index') }}">{{ __('My applications') }}</a> <a class="btn alt" href="{{ route('scholarships.index') }}">{{ __('Scholarships') }}</a> <a class="btn alt" href="{{ route('matches.index') }}">{{ __('My matches') }}</a> <a class="btn alt" href="{{ route('submissions.index') }}">{{ __('My submissions') }}</a></p>
@endsection
