@extends('layouts.app')
@section('title', __('Register'))
@section('content')
<form method="POST" action="{{ route('register') }}" class="card form">
    @csrf
    <h1>{{ __('Register') }}</h1>
    <label>{{ __('Name') }}<input type="text" name="name" value="{{ old('name') }}" required autofocus></label>
    @error('name')<p class="error">{{ $message }}</p>@enderror
    <label>{{ __('Email') }}<input type="email" name="email" value="{{ old('email') }}" required></label>
    @error('email')<p class="error">{{ $message }}</p>@enderror
    <label>{{ __('Password') }}<input type="password" name="password" required></label>
    @error('password')<p class="error">{{ $message }}</p>@enderror
    <label>{{ __('Confirm password') }}<input type="password" name="password_confirmation" required></label>
    <button class="btn" type="submit">{{ __('Register') }}</button>
</form>
@endsection
