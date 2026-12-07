@extends('layouts.app')
@section('title', __('My profile'))
@section('content')
<form method="POST" action="{{ route('profile.update') }}" class="card form">
    @csrf @method('PUT')
    <h1>{{ __('My profile') }}</h1>
    <p><small>{{ __('Used only to match scholarships for you. Anything left empty is treated as unknown, not as a no.') }}</small></p>
    <label>{{ __('Nationality') }}<select name="nationality">
        <option value="">{{ __('Not set') }}</option>
        @foreach(\App\Support\Countries::options() as $en => $label)<option value="{{ $en }}" @selected(old('nationality', $profile->nationality) === $en)>{{ $label }}</option>@endforeach
    </select></label>
    @error('nationality')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Target level') }}<select name="target_level">
        <option value="">{{ __('Not set') }}</option>
        @foreach(\App\Models\Scholarship::LEVELS as $l)<option value="{{ $l }}" @selected(old('target_level', $profile->target_level) === $l)>{{ __('level.'.$l) }}</option>@endforeach
    </select></label>
    @error('target_level')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Birth date') }}<input type="date" name="birth_date" value="{{ old('birth_date', $profile->birth_date?->format('Y-m-d')) }}"></label>
    @error('birth_date')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Average (%)') }}<input type="text" inputmode="decimal" name="average_percent" value="{{ old('average_percent', $profile->average_percent) }}"></label>
    @error('average_percent')<p class="error" role="alert">{{ $message }}</p>@enderror
    @foreach(['has_english_test' => 'I have an English test (IELTS, TOEFL, Duolingo...)', 'has_moi' => 'I have a medium-of-instruction letter'] as $name => $label)
        @php $cur = old($name, $profile->{$name} === null ? '' : ($profile->{$name} ? '1' : '0')); @endphp
        <label>{{ __($label) }}<select name="{{ $name }}">
            <option value="" @selected($cur === '')>{{ __('Not answered') }}</option>
            <option value="1" @selected($cur === '1')>{{ __('Yes') }}</option>
            <option value="0" @selected($cur === '0')>{{ __('No') }}</option>
        </select></label>
        @error($name)<p class="error" role="alert">{{ $message }}</p>@enderror
    @endforeach
    <button class="btn" type="submit">{{ __('Save') }}</button>
</form>
@endsection
