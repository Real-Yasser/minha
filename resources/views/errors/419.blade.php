@extends('layouts.app')
@section('title', __('Session expired'))
@section('content')
<section class="hero"><h1>419</h1><p>{{ __('Session expired') }}. {{ __('Your session expired. Go back, reload the page and try again.') }}</p>
<a class="btn" href="{{ route('home') }}">{{ __('Home') }}</a></section>
@endsection
