@extends('layouts.app')
@section('content')
<section class="hero">
    <h1>{{ __('Track every scholarship in one place') }}</h1>
    <p>{{ __('Find scholarships, follow deadlines and keep your documents ready.') }}</p>
    @guest
        <a class="btn" href="{{ route('register') }}">{{ __('Get started') }}</a>
    @else
        <a class="btn" href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    @endguest
</section>
@endsection
