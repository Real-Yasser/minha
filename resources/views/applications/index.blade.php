@extends('layouts.app')
@section('title', __('My applications'))
@section('content')
<h1>{{ __('My applications') }}</h1>
@if($columns->flatten()->isEmpty())
    <div class="card">{{ __('You are not tracking any scholarship yet.') }} <a href="{{ route('scholarships.index') }}">{{ __('Browse scholarships') }}</a></div>
@endif
<div class="board">
@foreach($columns as $status => $items)
    <section class="col">
        <h2>{{ __('appstatus.'.$status) }} <span class="badge">{{ $items->count() }}</span></h2>
        @foreach($items as $a)
            @php
                $d = $a->scholarship->deadline;
                $days = $d ? (int) today()->diffInDays($d, false) : null;
                $done = $a->checklistItems->where('done', true)->count();
                $total = $a->checklistItems->count();
            @endphp
            <a class="card item" href="{{ route('applications.show', $a) }}">
                <strong>{{ $a->scholarship->title() }}</strong><br>
                @if($d === null)<small>{{ __('Deadline') }}: {{ __('Not specified') }}</small>
                @elseif($days < 0)<span class="badge bad">{{ __('Closed') }}</span>
                @else<span class="badge {{ $days <= 7 ? 'bad' : ($days <= 30 ? 'warn' : '') }}">{{ trans_choice('{0} Today|{1} 1 day left|[2,*] :n days left', $days, ['n' => $days]) }}</span>@endif
                <br><small>{{ __('Documents') }}: {{ $done }}/{{ $total }}</small>
            </a>
        @endforeach
    </section>
@endforeach
</div>
@endsection
