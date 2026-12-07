@extends('layouts.app')
@section('title', $application->scholarship->title())
@section('content')
@php $s = $application->scholarship; $d = $s->deadline; $days = $d ? (int) today()->diffInDays($d, false) : null; @endphp
<p><a href="{{ route('applications.index') }}">&larr; {{ __('My applications') }}</a></p>
<div class="card">
    <h1>{{ $s->title() }}</h1>
    <p><a href="{{ route('scholarships.show', $s) }}">{{ __('Scholarship details') }}</a> ·
       <a href="{{ $s->source_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ __('Official source') }}</a></p>
    <p>{{ __('Deadline') }}: <bdi dir="ltr">{{ $d?->format('Y-m-d') ?? __('Not specified') }}</bdi>
        @if($days !== null)
            @if($days < 0)<span class="badge bad">{{ __('Closed') }}</span>
            @else<span class="badge {{ $days <= 7 ? 'bad' : ($days <= 30 ? 'warn' : '') }}">{{ trans_choice('{0} Today|{1} 1 day left|[2,*] :n days left', $days, ['n' => $days]) }}</span>@endif
        @endif</p>
    <p><small>{{ __('Always confirm the deadline and time zone on the official source.') }}</small></p>
    <form method="POST" action="{{ route('applications.update', $application) }}" class="form">
        @csrf @method('PUT')
        <label>{{ __('Status') }}
            <select name="status">@foreach(\App\Models\Application::STATUSES as $st)<option value="{{ $st }}" @selected(old('status', $application->status) === $st)>{{ __('appstatus.'.$st) }}</option>@endforeach</select></label>
        @error('status')<p class="error" role="alert">{{ $message }}</p>@enderror
        <label>{{ __('Notes') }}<textarea name="notes">{{ old('notes', $application->notes) }}</textarea></label>
        @error('notes')<p class="error" role="alert">{{ $message }}</p>@enderror
        <button class="btn" type="submit">{{ __('Save') }}</button>
    </form>
</div>

<div class="card">
    <h2>{{ __('Documents checklist') }} ({{ $application->checklistItems->where('done', true)->count() }}/{{ $application->checklistItems->count() }})</h2>
    <ul class="checklist">
    @foreach($application->checklistItems as $item)
        <li>
            <form class="inline" method="POST" action="{{ route('applications.items.toggle', [$application, $item]) }}">@csrf @method('PATCH')
                <button class="btn small {{ $item->done ? '' : 'alt' }}" type="submit">{{ $item->done ? '✓' : '○' }}</button></form>
            <span @class(['done' => $item->done])>{{ $item->label }}</span>
            <form class="inline" method="POST" action="{{ route('applications.items.destroy', [$application, $item]) }}">@csrf @method('DELETE')
                <button class="btn small danger" type="submit" aria-label="{{ __('Delete') }}">×</button></form>
        </li>
    @endforeach
    </ul>
    <p><a class="btn small alt" href="{{ route('applications.print', $application) }}">{{ __('Print checklist') }}</a> <a class="btn small alt" href="{{ route('applications.calendar', $application) }}">{{ __('Add deadlines to calendar') }}</a></p>
    <form method="POST" action="{{ route('applications.items.store', $application) }}" class="form">@csrf
        <label>{{ __('Add a document') }}<input type="text" name="label" maxlength="150" required></label>
        @error('label')<p class="error" role="alert">{{ $message }}</p>@enderror
        <button class="btn" type="submit">{{ __('Add') }}</button>
    </form>
</div>

@if($s->deadlines->isNotEmpty())
<div class="card"><h2>{{ __('Key dates') }}</h2><ul>
@foreach($s->deadlines as $dl)
    <li><strong>{{ $dl->label() }}</strong>: <bdi dir="ltr">{{ $dl->due_on?->format('Y-m-d') ?? __('Date unknown') }}</bdi>@if($dl->due_time) <bdi dir="ltr">{{ substr($dl->due_time, 0, 5) }}@if($dl->timezone) ({{ $dl->timezone }})@endif</bdi> @endif
        @if($dl->is_estimated)<span class="badge warn">{{ __('Estimated') }}</span>@endif</li>
@endforeach</ul></div>
@endif

<form method="POST" action="{{ route('applications.destroy', $application) }}" onsubmit="return confirm({{ Js::from(__('Stop tracking this scholarship?')) }})">@csrf @method('DELETE')
    <button class="btn danger" type="submit">{{ __('Stop tracking') }}</button></form>
@endsection
