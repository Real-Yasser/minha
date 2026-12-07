@extends('layouts.app')
@section('title', __('Admin'))
@section('content')
<h1>{{ __('Admin dashboard') }}</h1>
<div class="grid">
    <div class="card"><h2>{{ $users }}</h2><p>{{ __('Users') }}</p></div>
    <div class="card"><h2>{{ $scholarships }}</h2><p>{{ __('Approved scholarships') }}</p></div>
    <div class="card"><h2>{{ $pending }}</h2><p>{{ __('Pending review') }}</p></div>
    <div class="card"><h2>{{ $applications }}</h2><p>{{ __('Applications') }}</p></div>
</div>

@php
$bars = function ($rows, $labeler) {
    $max = max(1, $rows->max() ?? 1);
    return $rows->map(fn ($n, $k) => ['label' => $labeler($k), 'n' => $n, 'pct' => round($n / $max * 100)]);
};
@endphp
<div class="grid charts">
@foreach([
    [__('Applications by status'), $bars($appStatus, fn ($k) => __('appstatus.'.$k))],
    [__('Listings by review status'), $bars($listing, fn ($k) => __('status.'.$k))],
    [__('Approved scholarships by country'), $bars($byCountry, fn ($k) => \App\Support\Countries::label($k))],
] as [$title, $rows])
    <section class="card" aria-label="{{ $title }}">
        <h2 class="h2s">{{ $title }}</h2>
        @if($rows->sum('n') === 0)<p class="muted">{{ __('No data yet') }}</p>@else
        <ul class="bars">
        @foreach($rows as $r)
            <li><span class="bl">{{ $r['label'] }}</span>
                <span class="bt" role="img" aria-label="{{ $r['label'] }}: {{ $r['n'] }}"><span class="bf" style="width:{{ $r['pct'] }}%"></span></span>
                <span class="bn">{{ $r['n'] }}</span></li>
        @endforeach
        </ul>@endif
    </section>
@endforeach
    <section class="card">
        <h2 class="h2s">{{ __('Most tracked scholarships') }}</h2>
        @forelse($popular as $s)
            <p>{{ $s->title() }} <span class="badge">{{ $s->applications_count }}</span></p>
        @empty<p class="muted">{{ __('No data yet') }}</p>@endforelse
        <p class="muted"><small>{{ __('Listings with at least one unknown funding part') }}: {{ $unknownFunding }}</small></p>
    </section>
</div>
<p><a class="btn" href="{{ route('admin.scholarships.index') }}">{{ __('Manage scholarships') }}</a> <a class="btn alt" href="{{ route('admin.users.index') }}">{{ __('Students') }}</a></p>
@endsection
