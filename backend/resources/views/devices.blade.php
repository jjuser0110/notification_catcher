@extends('layouts.sidebar')
@section('title', __('Devices'))

@section('content')
<div class="page-head"><h1>{{ __('Notification Catcher — Devices') }}</h1></div>

<div class="cards">
    <div class="card"><div class="label">{{ __('Phones') }}</div><div class="value">{{ $deviceStats['devices'] }}</div></div>
    <div class="card"><div class="label">{{ __('Online now') }}</div><div class="value" style="color:var(--green)">{{ $deviceStats['online'] }}</div></div>
    <div class="card"><div class="label">{{ __('Notifications') }}</div><div class="value">{{ number_format($deviceStats['notifications']) }}</div></div>
    <div class="card"><div class="label">{{ __('SMS') }}</div><div class="value">{{ number_format($deviceStats['sms']) }}</div></div>
</div>

@if($devices->isEmpty())
    <div class="empty">{{ __('No phones yet.') }}</div>
@else
<div class="table-wrap"><table>
    <thead><tr><th>{{ __('Status') }}</th><th>{{ __('Name') }}</th><th>{{ __('Device') }}</th><th>{{ __('Android') }}</th><th class="right">{{ __('Messages') }}</th><th>{{ __('Last seen') }}</th><th class="right"></th></tr></thead>
    <tbody>
        @foreach($devices as $d)
        <tr>
            <td data-label="Status"><span class="tag {{ $d->isOnline() ? 'on' : 'off' }}">{{ __($d->isOnline() ? 'Online' : 'Offline') }}</span></td>
            <td data-label="Name"><strong>{{ $d->name }}</strong></td>
            <td data-label="Device" class="muted">{{ $d->manufacturer }} {{ $d->model }}</td>
            <td data-label="Android" class="muted">{{ $d->android_version ? 'Android '.$d->android_version : '—' }}</td>
            <td data-label="Messages" class="right">{{ number_format($d->messages_count) }}</td>
            <td data-label="Last seen" class="muted">{{ $d->last_seen_at?->diffForHumans() ?? 'never' }}</td>
            <td class="right actions"><a href="{{ route('messages', ['device' => $d->id]) }}" class="btn ghost sm">{{ __('View') }}</a></td>
        </tr>
        @endforeach
    </tbody>
</table></div>
@endif
@endsection
