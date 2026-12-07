@extends('layouts.app')
@section('title', __('Log in'))
@section('noindex', '1')
@section('content')
<form method="POST" action="{{ route('login') }}" class="card form">
    @csrf
    <h1>{{ __('Log in') }}</h1>
    <label>{{ __('Email') }}<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
    @error('email')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Password') }}<input type="password" name="password" required autocomplete="current-password"></label>
    @error('password')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}</label>
    <button class="btn" type="submit">{{ __('Log in') }}</button>
</form>
@endsection
