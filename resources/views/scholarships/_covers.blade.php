@foreach(['tuition' => 'Tuition', 'stipend' => 'Living stipend', 'housing' => 'Housing', 'flights' => 'Flights'] as $key => $label)
    @if($scholarship->{'covers_'.$key})<span class="badge">{{ __($label) }}</span>@endif
@endforeach
@unless($scholarship->covers_tuition || $scholarship->covers_stipend || $scholarship->covers_housing || $scholarship->covers_flights)
    <span class="badge warn">{{ __('Coverage not specified') }}</span>
@endunless
