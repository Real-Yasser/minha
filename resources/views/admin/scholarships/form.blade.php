@extends('layouts.app')
@section('title', $scholarship->exists ? __('Edit') : __('Add scholarship'))
@section('content')
@php
    $field = fn ($name) => old($name, $scholarship->{$name} instanceof \Carbon\CarbonInterface ? $scholarship->{$name}->format('Y-m-d') : $scholarship->{$name});
@endphp
<form method="POST" class="card form" action="{{ $scholarship->exists ? route('admin.scholarships.update', $scholarship) : route('admin.scholarships.store') }}">
    @csrf
    @if($scholarship->exists) @method('PUT') @endif
    <h1>{{ $scholarship->exists ? __('Edit') : __('Add scholarship') }}</h1>
    @if($errors->any())<p class="error" role="alert">{{ __('Please fix the errors below.') }}</p>@endif
    @foreach(['title_en' => 'Title (English)', 'title_ar' => 'Title (Arabic)', 'provider_en' => 'Provider (English)', 'provider_ar' => 'Provider (Arabic)', 'field' => 'Field'] as $name => $label)
        <label>{{ __($label) }}<input type="text" name="{{ $name }}" value="{{ $field($name) }}"></label>
        @error($name)<p class="error" role="alert">{{ $message }}</p>@enderror
    @endforeach
    <label>{{ __('Country') }}<select name="country" required>
        <option value="">{{ __('Choose') }}</option>
        @foreach(\App\Support\Countries::options() as $en => $label)<option value="{{ $en }}" @selected($field('country') === $en)>{{ $label }}</option>@endforeach
    </select></label>
    @error('country')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Level') }}<select name="level">@foreach(\App\Models\Scholarship::LEVELS as $l)<option value="{{ $l }}" @selected($field('level') === $l)>{{ __('level.'.$l) }}</option>@endforeach</select></label>
    @foreach(['description_en' => 'Description (English)', 'description_ar' => 'Description (Arabic)', 'nationality_rules' => 'Nationality rules', 'language_rules' => 'Language requirements'] as $name => $label)
        <label>{{ __($label) }}<textarea name="{{ $name }}">{{ $field($name) }}</textarea></label>
        @error($name)<p class="error" role="alert">{{ $message }}</p>@enderror
    @endforeach
    @foreach(['covers_tuition' => 'Tuition', 'covers_stipend' => 'Living stipend', 'covers_housing' => 'Housing', 'covers_flights' => 'Flights'] as $name => $label)
        @php $cur = old($name, $scholarship->{$name} === null ? '' : ($scholarship->{$name} ? '1' : '0')); @endphp
        <label>{{ __($label) }}
            <select name="{{ $name }}">
                <option value="" @selected($cur === '')>{{ __('Unknown') }}</option>
                <option value="1" @selected($cur === '1')>{{ __('Covered') }}</option>
                <option value="0" @selected($cur === '0')>{{ __('Not covered') }}</option>
            </select></label>
        @error($name)<p class="error" role="alert">{{ $message }}</p>@enderror
    @endforeach
    <fieldset class="card">
        <legend>{{ __('Eligibility rules for the matcher') }}</legend>
        <p><small>{{ __('Leave empty if the official page does not say. Empty means unknown, not "open to everyone".') }}</small></p>
        <label>{{ __('Eligible nationalities') }}
            <select name="eligible_nationalities[]" multiple size="6">
                @php $sel = old('eligible_nationalities', $scholarship->eligible_nationalities ?? []); @endphp
                @foreach(\App\Support\Countries::options() as $en => $label)<option value="{{ $en }}" @selected(in_array($en, (array) $sel, true))>{{ $label }}</option>@endforeach
            </select></label>
        @error('eligible_nationalities.*')<p class="error" role="alert">{{ $message }}</p>@enderror
        <label>{{ __('Minimum average (%)') }}<input type="text" inputmode="decimal" name="min_average_percent" value="{{ old('min_average_percent', $scholarship->min_average_percent) }}"></label>
        @error('min_average_percent')<p class="error" role="alert">{{ $message }}</p>@enderror
        <label>{{ __('Maximum age') }}<input type="text" inputmode="numeric" name="max_age" value="{{ old('max_age', $scholarship->max_age) }}"></label>
        @error('max_age')<p class="error" role="alert">{{ $message }}</p>@enderror
        @foreach(['requires_english_proof' => 'English proof required', 'accepts_moi' => 'Medium-of-instruction letter accepted'] as $name => $label)
            @php $cur = old($name, $scholarship->{$name} === null ? '' : ($scholarship->{$name} ? '1' : '0')); @endphp
            <label>{{ __($label) }}
                <select name="{{ $name }}">
                    <option value="" @selected($cur === '')>{{ __('Unknown') }}</option>
                    <option value="1" @selected($cur === '1')>{{ __('Yes') }}</option>
                    <option value="0" @selected($cur === '0')>{{ __('No') }}</option>
                </select></label>
        @endforeach
    </fieldset>
    <label>{{ __('Deadline') }}<input type="date" name="deadline" value="{{ $field('deadline') }}"></label>
    @error('deadline')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Official source') }}<input type="url" name="source_url" value="{{ $field('source_url') }}" required></label>
    @error('source_url')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Last verified') }}<input type="date" name="last_verified_at" value="{{ $field('last_verified_at') }}"></label>
    @error('last_verified_at')<p class="error" role="alert">{{ $message }}</p>@enderror
    <button class="btn" type="submit">{{ __('Save') }}</button>
</form>
@endsection
