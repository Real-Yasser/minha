@foreach(['tuition' => 'Tuition', 'stipend' => 'Living stipend', 'housing' => 'Housing', 'flights' => 'Flights'] as $key => $label)
    @php $v = $scholarship->{'covers_'.$key}; @endphp
    @if($v === true)<span class="badge">{{ __($label) }}</span>
    @elseif($v === false)<span class="badge bad">{{ __($label) }}: {{ __('Not covered') }}</span>
    @else<span class="badge warn">{{ __($label) }}: {{ __('Unknown') }}</span>@endif
@endforeach
