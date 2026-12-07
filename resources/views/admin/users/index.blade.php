@extends('layouts.app')
@section('title', __('Students'))
@section('content')
<h1>{{ __('Students') }}</h1>
@if(session('generated_password'))
<div class="card ok"><p>{{ __('New password (shown once, write it down now):') }}</p>
    <p><strong><bdi dir="ltr">{{ session('generated_password') }}</bdi></strong></p></div>
@endif
<form method="GET" class="filters card"><div><label for="q">{{ __('Search name or email') }}</label>
    <input id="q" type="search" name="q" value="{{ $q }}" maxlength="100"></div>
    <div><button class="btn" type="submit">{{ __('Search') }}</button></div></form>
<table class="table">
<tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Set a new password') }}</th></tr>
@forelse($users as $u)
<tr><td>{{ $u->name }}</td><td><bdi dir="ltr">{{ $u->email }}</bdi></td>
<td><form method="POST" action="{{ route('admin.users.password', $u) }}" class="inline">@csrf
    <label class="muted" for="p{{ $u->id }}"><small>{{ __('Leave empty to generate one') }}</small></label><br>
    <input id="p{{ $u->id }}" type="text" name="password" autocomplete="off" dir="ltr" maxlength="72">
    <button class="btn small" type="submit" onclick="return confirm({{ Js::from(__('Change this student password and sign them out?')) }})">{{ __('Change') }}</button>
    @error('password')<span class="error" role="alert">{{ $message }}</span>@enderror</form></td></tr>
@empty<tr><td colspan="3" class="muted">{{ __('No data yet') }}</td></tr>
@endforelse
</table>
{{ $users->links() }}
@endsection
