@extends('layouts.app')
@section('title', __('My matches'))
@section('content')
<h1>{{ __('My matches') }}</h1>
<p><a class="btn" href="{{ route('profile.edit') }}">{{ __('Edit my profile') }}</a></p>
@unless($hasProfile)<div class="card">{{ __('Fill in your profile to get better matches.') }}</div>@endunless
<p><small>{{ __('This is a rule-based check using the information recorded on each listing. It is not a promise of eligibility. Always read the official source.') }}</small></p>
@foreach(['likely' => 'Likely eligible', 'check' => 'Check details', 'not_eligible' => 'Not eligible', 'closed' => 'Closed'] as $key => $label)
    <h2>{{ __($label) }} <span class="badge">{{ count($groups[$key]) }}</span></h2>
    @forelse($groups[$key] as $row)
        <article class="card">
            <h3><a href="{{ route('scholarships.show', $row['scholarship']) }}">{{ $row['scholarship']->title() }}</a></h3>
            <p>{{ $row['scholarship']->countryLabel() }} · {{ __('level.'.$row['scholarship']->level) }}</p>
            <ul class="reasons">
                @foreach($row['reasons'] as $reason)
                    <li class="r-{{ $reason['status'] }}">{{ ['ok' => '✓', 'fail' => '✗', 'unknown' => '?', 'gap' => '!'][$reason['status']] }} {{ $reason['text'] }}</li>
                @endforeach
            </ul>
            @if($row['scholarship']->nationality_rules)<p><small><strong>{{ __('Nationality rules') }}:</strong> <bdi>{{ $row['scholarship']->nationality_rules }}</bdi></small></p>@endif
        </article>
    @empty
        <p class="muted">{{ __('None.') }}</p>
    @endforelse
@endforeach
@endsection
