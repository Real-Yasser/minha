@extends('layouts.app')
@section('title', __('Scholarships'))
@section('content')
<h1>{{ __('Scholarships') }}</h1>
<form method="GET" action="{{ route('scholarships.index') }}" class="card filters">
    <label>{{ __('Search') }}<input type="search" name="q" value="{{ request('q') }}" maxlength="100"></label>
    <label>{{ __('Country') }}
        <select name="country"><option value="">{{ __('All') }}</option>
            @foreach($countries as $c)<option value="{{ $c }}" @selected(request('country') === $c)>{{ \App\Support\Countries::label($c) }}</option>@endforeach
        </select></label>
    <label>{{ __('Level') }}
        <select name="level"><option value="">{{ __('All') }}</option>
            @foreach(\App\Models\Scholarship::LEVELS as $l)<option value="{{ $l }}" @selected(request('level') === $l)>{{ __('level.'.$l) }}</option>@endforeach
        </select></label>
    <div class="f-checks">
        <span class="f-label">{{ __('Funding') }}</span>
        <div class="checks-row">
            @foreach(['tuition' => 'Tuition', 'stipend' => 'Living stipend', 'housing' => 'Housing', 'flights' => 'Flights'] as $key => $label)
                <label class="chk"><input type="checkbox" name="covers[]" value="{{ $key }}" @checked(in_array($key, (array) request('covers', [])))> {{ __($label) }}</label>
            @endforeach
        </div>
    </div>
    <div class="f-foot">
        <label class="chk"><input type="checkbox" name="open" value="1" @checked(request()->boolean('open'))> {{ __('Open deadlines only') }}</label>
        <div class="f-actions"><button class="btn" type="submit">{{ __('Filter') }}</button> <a class="reset" href="{{ route('scholarships.index') }}">{{ __('Reset') }}</a></div>
    </div>
</form>

@forelse($scholarships as $scholarship)
    <article class="card">
        <h2><a href="{{ route('scholarships.show', $scholarship) }}">{{ $scholarship->title() }}</a></h2>
        @php $prov = app()->getLocale() === 'ar' ? ($scholarship->provider_ar ?: $scholarship->provider_en) : ($scholarship->provider_en ?: $scholarship->provider_ar); @endphp
        <p>@if($prov){{ $prov }} · @endif{{ $scholarship->countryLabel() }} · {{ __('level.'.$scholarship->level) }}
            @if($scholarship->deadline) · {{ __('Deadline') }}: <bdi dir="ltr">{{ $scholarship->deadline->format('Y-m-d') }}</bdi>
                @if($scholarship->deadline->isPast())<span class="badge bad">{{ __('Closed') }}</span>@endif
            @endif</p>
        <p>@include('scholarships._covers', ['scholarship' => $scholarship])</p>
    </article>
@empty
    <div class="card">{{ __('No scholarships match these filters.') }}</div>
@endforelse
{{ $scholarships->links('pagination') }}
@endsection
