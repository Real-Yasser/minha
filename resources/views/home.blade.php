@extends('layouts.app')
@section('content')
<section class="hero">
    <h1>{{ __('Track every scholarship in one place') }}</h1>
    <p>{{ __('Find scholarships, follow deadlines and keep your documents ready.') }}</p>
    @guest
        <a class="btn" href="{{ route('register') }}">{{ __('Get started') }}</a>
        <a class="btn alt" href="{{ route('scholarships.index') }}">{{ __('Browse scholarships') }}</a>
    @else
        <a class="btn" href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
    @endguest
</section>
<section class="steps">
    <div class="card"><h2>{{ __('1. Find') }}</h2><p>{{ __('Every listing links to the official page and shows when we last checked it.') }}</p></div>
    <div class="card"><h2>{{ __('2. Check') }}</h2><p>{{ __('See which scholarships fit your profile. Anything we do not know is shown as unknown, never as no.') }}</p></div>
    <div class="card"><h2>{{ __('3. Track') }}</h2><p>{{ __('Keep a documents checklist, see the days left and print it with a QR code.') }}</p></div>
</section>
@if($latest->isNotEmpty())
<section>
    <h2>{{ __('Recently verified') }}</h2>
    <div class="lead-list">
    @foreach($latest as $s)
        <a class="card item" href="{{ route('scholarships.show', $s) }}"><strong>{{ $s->title() }}</strong>
            <br><small class="muted">{{ $s->countryLabel() }} · {{ __('Last verified') }}: <bdi dir="ltr">{{ $s->last_verified_at?->format('Y-m-d') }}</bdi></small></a>
    @endforeach
    </div>
</section>
@endif
@endsection
