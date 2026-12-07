@extends('layouts.app')
@section('title', $application->scholarship->title())
@section('content')
@php $s = $application->scholarship; $d = $s->deadline; @endphp
<p class="noprint"><a href="{{ route('applications.show', $application) }}">&larr; {{ __('Back') }}</a>
    <button class="btn small" type="button" onclick="window.print()">{{ __('Print or save as PDF') }}</button></p>
<div class="card">
    <div class="printhead">
        <div>
            <h1>{{ $s->title() }}</h1>
            <p>{{ __('Status') }}: {{ __('appstatus.'.$application->status) }}<br>
               {{ __('Deadline') }}: <bdi dir="ltr">{{ $d?->format('Y-m-d') ?? __('Not specified') }}</bdi><br>
               {{ __('Printed on') }}: <bdi dir="ltr">{{ today()->format('Y-m-d') }}</bdi></p>
            <p><small>{{ __('Always confirm the deadline and time zone on the official source.') }}</small></p>
        </div>
        <div class="qr" aria-label="{{ __('Scan to open the official source') }}">{!! $qr !!}<br><small>{{ __('Scan to open the official source') }}</small></div>
    </div>
    <h2>{{ __('Documents checklist') }}</h2>
    <ul class="checklist">
    @foreach($application->checklistItems as $item)
        <li><span class="box">{{ $item->done ? '✓' : '' }}</span><span>{{ $item->label }}</span></li>
    @endforeach
    </ul>
    <p><small><bdi dir="ltr">{{ $s->source_url }}</bdi></small></p>
</div>
@endsection
