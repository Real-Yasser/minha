@extends('layouts.app')
@section('title', __('Admin'))
@section('content')
<h1>{{ __('Admin dashboard') }}</h1>
<div class="grid">
    <div class="card"><h2>{{ $users }}</h2><p>{{ __('Users') }}</p></div>
    <div class="card"><h2>{{ $scholarships }}</h2><p>{{ __('Approved scholarships') }}</p></div>
    <div class="card"><h2>{{ $pending }}</h2><p>{{ __('Pending review') }}</p></div>
    <div class="card"><h2>{{ $applications }}</h2><p>{{ __('Applications') }}</p></div>
</div>
<p><a class="btn" href="{{ route('admin.scholarships.index') }}">{{ __('Manage scholarships') }}</a></p>
@endsection
