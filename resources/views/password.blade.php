@extends('layouts.app')
@section('title', __('Change password'))
@section('content')
<h1>{{ __('Change password') }}</h1>
<form method="POST" action="{{ route('password.update') }}" class="form card">@csrf @method('PUT')
    <label for="cp">{{ __('Current password') }}</label><input id="cp" type="password" name="current_password" required autocomplete="current-password">
    @error('current_password')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label for="np">{{ __('New password') }}</label><input id="np" type="password" name="password" required autocomplete="new-password">
    @error('password')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label for="npc">{{ __('Confirm password') }}</label><input id="npc" type="password" name="password_confirmation" required autocomplete="new-password">
    <button class="btn" type="submit">{{ __('Save') }}</button>
</form>
@endsection
