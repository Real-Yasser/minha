@extends('layouts.app')
@section('title', __('Manage scholarships'))
@section('content')
<h1>{{ __('Manage scholarships') }}</h1>
<p><a class="btn" href="{{ route('admin.scholarships.create') }}">{{ __('Add scholarship') }}</a>
    @foreach([null => 'All', 'pending' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $s => $label)
        <a href="{{ route('admin.scholarships.index', $s ? ['status' => $s] : []) }}">{{ __($label) }}</a> 
    @endforeach</p>
<table class="table">
    <tr><th>{{ __('Title') }}</th><th>{{ __('Country') }}</th><th>{{ __('Deadline') }}</th><th>{{ __('Status') }}</th><th></th></tr>
    @forelse($scholarships as $s)
        <tr>
            <td>{{ $s->title() }}</td><td>{{ $s->countryLabel() }}</td><td><bdi dir="ltr">{{ $s->deadline?->format('Y-m-d') }}</bdi></td>
            <td>{{ __('status.'.$s->status) }}</td>
            <td>
                <a class="btn small" href="{{ route('admin.scholarships.edit', $s) }}">{{ __('Edit') }}</a>
                @if($s->status !== 'approved')
                    <form class="inline" method="POST" action="{{ route('admin.scholarships.status', $s) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="btn small" type="submit">{{ __('Approve') }}</button></form>
                @endif
                @if($s->status !== 'rejected')
                    <form class="inline" method="POST" action="{{ route('admin.scholarships.status', $s) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="btn small alt" type="submit">{{ __('Reject') }}</button></form>
                @endif
                <form class="inline" method="POST" action="{{ route('admin.scholarships.destroy', $s) }}" onsubmit="return confirm({{ Js::from(__('Delete this scholarship?')) }})">@csrf @method('DELETE')<button class="btn small danger" type="submit">{{ __('Delete') }}</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5">{{ __('No scholarships match these filters.') }}</td></tr>
    @endforelse
</table>
{{ $scholarships->links('pagination') }}
@endsection
