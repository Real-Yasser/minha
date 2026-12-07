@extends('layouts.app')
@section('title', $scholarship->title())
@section('content')
<p><a href="{{ route('scholarships.index') }}">&larr; {{ __('Scholarships') }}</a></p>
<article class="card">
    <h1>{{ $scholarship->title() }}</h1>
    @php $provider = app()->getLocale() === 'ar' ? ($scholarship->provider_ar ?: $scholarship->provider_en) : ($scholarship->provider_en ?: $scholarship->provider_ar);
         $desc = app()->getLocale() === 'ar' ? ($scholarship->description_ar ?: $scholarship->description_en) : ($scholarship->description_en ?: $scholarship->description_ar); @endphp
    @if($provider)<p>{{ $provider }}</p>@endif
    <p>@include('scholarships._covers', ['scholarship' => $scholarship])</p>
    @if($desc)<p>{{ $desc }}</p>@endif
    <dl class="facts">
        <dt>{{ __('Country') }}</dt><dd>{{ $scholarship->country }}</dd>
        <dt>{{ __('Level') }}</dt><dd>{{ __('level.'.$scholarship->level) }}@if($scholarship->field) · {{ $scholarship->field }}@endif</dd>
        <dt>{{ __('Deadline') }}</dt><dd>{{ $scholarship->deadline?->format('Y-m-d') ?? __('Not specified') }}
            @if($scholarship->deadline?->isPast())<span class="badge bad">{{ __('Closed') }}</span>@endif</dd>
        @if($scholarship->nationality_rules)<dt>{{ __('Nationality rules') }}</dt><dd>{{ $scholarship->nationality_rules }}</dd>@endif
        @if($scholarship->language_rules)<dt>{{ __('Language requirements') }}</dt><dd>{{ $scholarship->language_rules }}</dd>@endif
        <dt>{{ __('Official source') }}</dt><dd><a href="{{ $scholarship->source_url }}" rel="noopener noreferrer nofollow" target="_blank">{{ $scholarship->source_url }}</a></dd>
        <dt>{{ __('Last verified') }}</dt><dd>{{ $scholarship->last_verified_at?->format('Y-m-d') ?? __('Not specified') }}</dd>
    </dl>
</article>
@endsection
