@extends('layouts.sidebar')
@section('title', __('Messages'))

@section('content')
<div class="page-head"><h1>{{ __('Notification Catcher — Messages') }}</h1></div>

<form method="GET" action="{{ route('messages') }}" class="panel" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
    <select name="device" style="width:auto;">
        <option value="">{{ __('All phones') }}</option>
        @foreach($devices as $device)
            <option value="{{ $device->id }}" @selected(($filters['device'] ?? null) == $device->id)>{{ $device->name }}</option>
        @endforeach
    </select>
    <select name="type" style="width:auto;">
        <option value="">{{ __('All types') }}</option>
        <option value="notification" @selected(($filters['type'] ?? null) === 'notification')>{{ __('Notifications') }}</option>
        <option value="sms" @selected(($filters['type'] ?? null) === 'sms')>{{ __('SMS') }}</option>
    </select>
    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Search text, sender, app…') }}" style="width:240px;">
    <button class="btn" type="submit">{{ __('Filter') }}</button>
    <a href="{{ route('messages') }}" class="btn ghost">{{ __('Reset') }}</a>
</form>

@if($messages->isEmpty())
    <div class="empty">{{ __('No messages match.') }}</div>
@else
<div class="table-wrap"><table>
    <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Phone') }}</th><th>{{ __('App / Sender') }}</th><th>{{ __('Content') }}</th><th>{{ __('Received') }}</th></tr></thead>
    <tbody>
        @foreach($messages as $message)
        <tr>
            <td data-label="Type"><span class="tag {{ $message->type === 'sms' ? 'approved' : 'on' }}">{{ $message->type === 'sms' ? 'SMS' : 'Notif' }}</span></td>
            <td data-label="Phone">{{ $message->device->name }}</td>
            <td data-label="App / Sender">
                @if($message->type === 'sms')
                    <strong>{{ $message->sender ?: 'Unknown' }}</strong>
                @else
                    <strong>{{ $message->app_name ?: $message->app_package }}</strong>
                @endif
            </td>
            <td data-label="Content">
                @if($message->title)<strong>{{ $message->title }}</strong><br>@endif
                <span class="muted">{{ \Illuminate\Support\Str::limit($message->body, 200) }}</span>
            </td>
            <td data-label="Received" class="muted" title="{{ $message->received_at }}">{{ $message->received_at->diffForHumans() }}</td>
        </tr>
        @endforeach
    </tbody>
</table></div>
<div>{{ $messages->links() }}</div>
@endif
@endsection
