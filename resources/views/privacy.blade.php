@extends('layouts.app')
@section('title', __('Privacy'))
@section('content')
<div class="card">
<h1>{{ __('Privacy') }}</h1>
<p>{{ __('Minha stores only what you enter: your account (name, email), your optional profile (nationality, study level, average, birth date, language proof), your tracked scholarships and checklists.') }}</p>
<p>{{ __('Only you can see your profile and applications. Administrators can see account names and emails to run the site, not your profile answers.') }}</p>
<p>{{ __('We do not sell data, do not use advertising trackers and do not send your data to other services. The site uses one session cookie to keep you signed in.') }}</p>
<p>{{ __('You can stop tracking any scholarship at any time. To delete your account, contact the site administrator.') }}</p>
</div>
@endsection
