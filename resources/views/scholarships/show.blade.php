@extends('layouts.app')
@section('title', $scholarship->title())
@section('description', \Illuminate\Support\Str::limit($scholarship->title().' - '.$scholarship->countryLabel().'. '.__('Official source and last verified date included.'), 155))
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
        <dt>{{ __('Country') }}</dt><dd>{{ $scholarship->countryLabel() }}</dd>
        <dt>{{ __('Level') }}</dt><dd>{{ __('level.'.$scholarship->level) }}@if($scholarship->field) · {{ $scholarship->field }}@endif</dd>
        <dt>{{ __('Deadline') }}</dt><dd><bdi dir="ltr">{{ $scholarship->deadline?->format('Y-m-d') ?? __('Not specified') }}</bdi>
            @if($scholarship->deadline?->isPast())<span class="badge bad">{{ __('Closed') }}</span>@endif</dd>
        @if($scholarship->nationality_rules)<dt>{{ __('Nationality rules') }}</dt><dd>{{ $scholarship->nationality_rules }}</dd>@endif
        @if($scholarship->language_rules)<dt>{{ __('Language requirements') }}</dt><dd>{{ $scholarship->language_rules }}</dd>@endif
        <dt>{{ __('Official source') }}</dt><dd><a href="{{ $scholarship->source_url }}" rel="noopener noreferrer nofollow" target="_blank"><bdi dir="ltr">{{ $scholarship->source_url }}</bdi></a></dd>
        <dt>{{ __('Last verified') }}</dt><dd><bdi dir="ltr">{{ $scholarship->last_verified_at?->format('Y-m-d') ?? __('Not specified') }}</bdi></dd>
    </dl>
    @auth
        @unless(auth()->user()->isAdmin())
        <form method="POST" action="{{ route('applications.store') }}">@csrf
            <input type="hidden" name="scholarship_id" value="{{ $scholarship->id }}">
            <button class="btn" type="submit">{{ __('Track this scholarship') }}</button>
        </form>
        @endunless
    @else
        <p><a href="{{ route('login') }}">{{ __('Log in to track this scholarship') }}</a></p>
    @endauth
</article>
@if($scholarship->deadlines->isNotEmpty())
<section class="card">
    <h2>{{ __('Key dates') }}</h2>
    <ul>
    @foreach($scholarship->deadlines as $d)
        <li><strong>{{ $d->label() }}</strong>:
            <bdi dir="ltr"><bdi dir="ltr">{{ $d->due_on?->format('Y-m-d') ?? __('Date unknown') }}</bdi></bdi>
            @if($d->due_time)<bdi dir="ltr">{{ substr($d->due_time, 0, 5) }}@if($d->timezone) ({{ $d->timezone }})@endif</bdi> @endif
            @if($d->is_estimated)<span class="badge warn">{{ __('Estimated') }}</span>@endif
            @if($d->dependsOn)<br><small>{{ __('Depends on') }}: {{ $d->dependsOn->label() }}</small>@endif
            @if($d->note)<br><small>{{ $d->note }}</small>@endif
        </li>
    @endforeach
    </ul>
</section>
@endif
@endsection
