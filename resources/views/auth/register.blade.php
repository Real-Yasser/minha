@extends('layouts.app')
@section('title', __('Register'))
@section('noindex', '1')
@section('content')
<form method="POST" action="{{ route('register') }}" class="card form">
    @csrf
    <h1>{{ __('Register') }}</h1>
    <label>{{ __('Name') }}<input type="text" name="name" autocomplete="name" value="{{ old('name') }}" required autofocus></label>
    @error('name')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Email') }}<input type="email" name="email" autocomplete="email" value="{{ old('email') }}" required></label>
    @error('email')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Password') }}<input type="password" name="password" autocomplete="new-password" required></label>
    @error('password')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Confirm password') }}<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
    <button class="btn" type="submit">{{ __('Register') }}</button>
</form>
@endsection
