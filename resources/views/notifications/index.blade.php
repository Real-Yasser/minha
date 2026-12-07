@extends('layouts.app')
@section('title', __('Notifications'))
@section('content')
<h1>{{ __('Notifications') }}</h1>
<form method="POST" action="{{ route('notifications.read') }}">@csrf <button class="btn small" type="submit">{{ __('Mark all as read') }}</button></form>
@forelse($notifications as $n)
    <div class="card">@unless($n->read_at)<span class="badge bad">{{ __('New') }}</span> @endunless{{ $n->text() }}<br><small>{{ $n->created_at->format('Y-m-d H:i') }}</small></div>
@empty
    <div class="card">{{ __('No notifications.') }}</div>
@endforelse
{{ $notifications->links('pagination') }}
@endsection
