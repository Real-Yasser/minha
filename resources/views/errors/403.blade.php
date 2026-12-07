@extends('layouts.app')
@section('title', __('Not allowed'))
@section('content')
<section class="hero"><h1>403</h1><p>{{ __('Not allowed') }}. {{ __('You do not have access to this page.') }}</p>
<a class="btn" href="{{ route('home') }}">{{ __('Home') }}</a></section>
@endsection
