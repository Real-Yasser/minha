@extends('layouts.app')
@section('title', __('My submissions'))
@section('content')
<h1>{{ __('My submissions') }}</h1>
<p><a class="btn" href="{{ route('submissions.create') }}">{{ __('Submit a scholarship') }}</a></p>
@forelse($scholarships as $s)
    <div class="card">{{ $s->title() }} <span class="badge {{ $s->status === 'approved' ? '' : ($s->status === 'rejected' ? 'bad' : 'warn') }}">{{ __('status.'.$s->status) }}</span></div>
@empty
    <div class="card">{{ __('You have not submitted anything yet.') }}</div>
@endforelse
@endsection
