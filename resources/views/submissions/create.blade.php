@extends('layouts.app')
@section('title', __('Submit a scholarship'))
@section('content')
<form method="POST" action="{{ route('submissions.store') }}" class="card form">
    @csrf
    <h1>{{ __('Submit a scholarship') }}</h1>
    <p><small>{{ __('Share a scholarship you found. It must have an official source link. An admin reviews it before it appears.') }}</small></p>
    <label>{{ __('Title (English)') }}<input type="text" name="title_en" value="{{ old('title_en') }}"></label>
    @error('title_en')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Title (Arabic)') }}<input type="text" name="title_ar" value="{{ old('title_ar') }}"></label>
    @error('title_ar')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Provider (English)') }}<input type="text" name="provider_en" value="{{ old('provider_en') }}"></label>
    <label>{{ __('Country') }}<select name="country" required><option value="">{{ __('Choose') }}</option>
        @foreach(\App\Support\Countries::options() as $en => $label)<option value="{{ $en }}" @selected(old('country') === $en)>{{ $label }}</option>@endforeach</select></label>
    @error('country')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Level') }}<select name="level">@foreach(\App\Models\Scholarship::LEVELS as $l)<option value="{{ $l }}" @selected(old('level', 'master') === $l)>{{ __('level.'.$l) }}</option>@endforeach</select></label>
    @error('level')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Field') }}<input type="text" name="field" value="{{ old('field') }}"></label>
    <label>{{ __('Description (English)') }}<textarea name="description_en">{{ old('description_en') }}</textarea></label>
    <label>{{ __('Deadline') }}<input type="date" name="deadline" value="{{ old('deadline') }}"></label>
    @error('deadline')<p class="error" role="alert">{{ $message }}</p>@enderror
    <label>{{ __('Official source') }}<input type="url" name="source_url" value="{{ old('source_url') }}" required></label>
    @error('source_url')<p class="error" role="alert">{{ $message }}</p>@enderror
    <button class="btn" type="submit">{{ __('Submit') }}</button>
</form>
@endsection
