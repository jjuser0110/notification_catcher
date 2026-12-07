@extends('layouts.sidebar')
@section('title', __('HK Public Holidays'))

@section('content')
<div class="page-head"><h1>{{ __('HK Public Holidays') }}</h1>
    <form method="GET" class="toolbar">
        <select name="year" onchange="this.form.submit()">
            @foreach($years as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach
        </select>
    </form>
    @if($canManage)
        <button type="button" class="btn" data-modal-open="holidayModal">{{ __('+ Add holiday') }}</button>
    @endif
    <div class="sub">{{ $canManage ? 'Add each public holiday date and its name.' : 'View only.' }}
        @if($next) Next holiday: <b>{{ $next->date->format('D, d M Y') }}</b> — {{ $next->name }}. @endif</div>
</div>

@if($canManage)
<div class="modal-overlay {{ $errors->any() ? 'open' : '' }}" id="holidayModal">
    <div class="modal">
        <div class="modal-head"><h2>{{ __('Add holiday') }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <form method="POST" action="{{ route('holidays.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field"><label>{{ __('Date') }}</label><input type="date" name="date" value="{{ old('date') }}" required></div>
                    <div class="field"><label>{{ __('Holiday name') }}</label><input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Lunar New Year's Day"></div>
                </div>
                <button class="btn" type="submit">{{ __('Add holiday') }}</button>
            </form>
        </div>
    </div>
</div>
@endif

@if($holidays->isEmpty())
    <div class="empty">No holidays added for {{ $year }}.</div>
@else
<div class="table-wrap"><table>
    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Day') }}</th><th>{{ __('Holiday') }}</th><th>{{ __('Status') }}</th>@if($canManage)<th>{{ __('Added by') }}</th><th class="right"></th>@endif</tr></thead>
    <tbody>
        @foreach($holidays as $h)
        @php $past = $h->date->lt(today()); $isToday = $h->date->isToday(); @endphp
        <tr @if($past) style="opacity:.6" @endif>
            <td><strong>{{ $h->date->format('Y-m-d') }}</strong></td>
            <td class="muted">{{ $h->date->format('l') }}</td>
            <td>{{ $h->name }}</td>
            <td><span class="tag {{ $isToday ? 'pending' : ($past ? 'off' : 'on') }}">{{ __($isToday ? 'Today' : ($past ? 'Passed' : 'Upcoming')) }}</span></td>
            @if($canManage)
                <td class="muted">{{ $h->creator?->username ?? '—' }}</td>
                <td class="right">
                    <form method="POST" action="{{ route('holidays.destroy', $h) }}" class="inline-form" onsubmit="return confirm('Remove this holiday?')">
                        @csrf @method('DELETE')
                        <button class="btn sm danger">{{ __('Remove') }}</button>
                    </form>
                </td>
            @endif
        </tr>
        @endforeach
    </tbody>
</table></div>
@endif
@endsection
