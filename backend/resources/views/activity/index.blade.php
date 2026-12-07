@extends('layouts.sidebar')
@section('title', __('Activities Log'))

@section('content')
<div class="page-head"><h1>{{ __('Activities Log') }}</h1>
    <form method="GET" class="toolbar">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if($tab === 'activity')
            <select name="action" onchange="this.form.submit()">
                <option value="">{{ __('All actions') }}</option>
                @foreach($actions as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ __(ucfirst(str_replace('_', ' ', $a))) }}</option>@endforeach
            </select>
            <select name="subject" onchange="this.form.submit()">
                <option value="">{{ __('All records') }}</option>
                @foreach($subjects as $s)<option value="{{ $s }}" @selected(request('subject') === $s)>{{ $s }}</option>@endforeach
            </select>
        @else
            <label class="switch" style="padding:6px 10px;"><input type="checkbox" name="online" value="1" @checked(request('online')) onchange="this.form.submit()"><span>{{ __('Online now') }}</span></label>
        @endif
        <input type="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $tab === 'login' ? 'Username' : 'Username / description' }}">
    </form>
</div>

<div class="tabs">
    <a href="{{ route('activity.index') }}" class="{{ $tab === 'activity' ? 'active' : '' }}">{{ __('Activity') }}</a>
    <a href="{{ route('activity.index', ['tab' => 'login']) }}" class="{{ $tab === 'login' ? 'active' : '' }}">{{ __('Login logs') }} <span class="tag on" style="margin-left:4px;">{{ $onlineNow }} online</span></a>
</div>

@if($rows->isEmpty())
    <div class="empty">{{ __('Nothing logged yet.') }}</div>
@elseif($tab === 'login')
<div class="table-wrap"><table>
    <thead><tr><th>{{ __('User') }}</th><th>{{ __('Role') }}</th><th>{{ __('Status') }}</th><th>{{ __('Online at') }}</th><th>{{ __('Offline at') }}</th><th>{{ __('Duration') }}</th><th>{{ __('Last seen') }}</th><th>{{ __('IP') }}</th><th>{{ __('Device') }}</th></tr></thead>
    <tbody>
        @foreach($rows as $l)
        @php $online = $l->isOnline(); $off = $l->offlineAt(); @endphp
        <tr>
            <td><strong>{{ $l->user?->username ?? '—' }}</strong></td>
            <td class="muted">{{ __(ucfirst($l->user?->role ?? '')) }}</td>
            <td><span class="tag {{ $online ? 'on' : 'off' }}">{{ __($online ? 'Online' : 'Offline') }}</span></td>
            <td>{{ $l->login_at->format('Y-m-d H:i:s') }}</td>
            <td>{{ $off?->format('Y-m-d H:i:s') ?? '—' }}
                @if($l->logout_type === 'logout')<div class="muted">{{ __('logged out') }}</div>@elseif($off)<div class="muted">{{ __('session ended') }}</div>@endif</td>
            <td class="num">{{ $l->durationLabel() }}</td>
            <td class="muted">{{ $l->last_seen_at?->format('Y-m-d H:i:s') }}</td>
            <td class="muted">{{ $l->ip_address }}</td>
            <td class="muted" style="max-width:260px;overflow:hidden;text-overflow:ellipsis;" title="{{ $l->user_agent }}">{{ \Illuminate\Support\Str::limit($l->user_agent, 40) }}</td>
        </tr>
        @endforeach
    </tbody>
</table></div>
{{ $rows->links() }}
@else
<div class="table-wrap"><table>
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Description') }}</th><th>{{ __('Changes') }}</th><th>{{ __('IP') }}</th></tr></thead>
    <tbody>
        @foreach($rows as $a)
        <tr>
            <td class="muted">{{ $a->created_at->format('Y-m-d H:i:s') }}</td>
            <td><strong>{{ $a->user?->username ?? 'guest' }}</strong></td>
            <td><span class="tag {{ in_array($a->action, ['deleted','rejected','login_failed']) ? 'off' : (in_array($a->action, ['created','approved','login']) ? 'on' : 'adjustment') }}">{{ __(ucfirst(str_replace('_', ' ', $a->action))) }}</span></td>
            <td>{{ $a->description }}</td>
            <td class="changes">
                @if($a->changes)
                    <details><summary>{{ count($a->changes) }} field{{ count($a->changes) > 1 ? 's' : '' }}</summary>
                        <div class="chg">
                        @foreach($a->changes as $field => $pair)
                            <div><span class="muted">{{ $field }}:</span>
                                @if(($pair[0] ?? null) !== null)<s class="muted">{{ is_bool($pair[0]) ? ($pair[0] ? 'true' : 'false') : $pair[0] }}</s> → @endif
                                <b>{{ is_bool($pair[1] ?? null) ? ($pair[1] ? 'true' : 'false') : ($pair[1] ?? '∅') }}</b></div>
                        @endforeach
                        </div>
                    </details>
                @else <span class="muted">—</span> @endif
            </td>
            <td class="muted">{{ $a->ip_address }}</td>
        </tr>
        @endforeach
    </tbody>
</table></div>
{{ $rows->links() }}
@endif

<style>
    .tabs { display:flex; gap:4px; border-bottom:1px solid var(--line); margin-bottom:14px; }
    .tabs a { padding:9px 14px; color:var(--muted); text-decoration:none; font-weight:600; font-size:13px; border-bottom:2px solid transparent; margin-bottom:-1px; }
    .tabs a.active { color:var(--text); border-bottom-color:var(--accent); }
    td.changes { white-space:normal; min-width:180px; }
    td.changes summary { cursor:pointer; color:var(--accent); font-size:12px; }
    .chg { margin-top:6px; font-size:12px; display:grid; gap:3px; max-width:420px; word-break:break-all; }
</style>
@endsection
