@extends('layouts.app')
@section('title', __('Page not found'))
@section('content')
<section class="hero"><h1>404</h1><p>{{ __('Page not found') }}. {{ __('This page does not exist or was moved.') }}</p>
<a class="btn" href="{{ route('home') }}">{{ __('Home') }}</a></section>
@endsection
