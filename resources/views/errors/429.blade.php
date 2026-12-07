@extends('layouts.app')
@section('title', __('Too many requests'))
@section('content')
<section class="hero"><h1>429</h1><p>{{ __('Too many requests') }}. {{ __('Please wait a moment and try again.') }}</p>
<a class="btn" href="{{ route('home') }}">{{ __('Home') }}</a></section>
@endsection
