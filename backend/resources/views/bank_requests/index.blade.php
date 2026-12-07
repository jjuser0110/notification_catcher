@extends('layouts.sidebar')
@section('title', __('Bank Requests'))

@section('content')
<div class="page-head"><h1>{{ __('Bank Requests') }}</h1>
    <form method="GET" class="toolbar">
        @if(request('account'))<input type="hidden" name="account" value="{{ request('account') }}">@endif
        <select name="status" onchange="this.form.submit()">
            <option value="">{{ __('All status') }}</option>
            @foreach(['success','failed'] as $s)
                <option value="{{ $s }}" @selected(request('status')===$s)>{{ __(ucfirst($s)) }}</option>
            @endforeach
        </select>
        <input type="date" name="date" value="{{ request('date') }}" onchange="this.form.submit()">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Merchant username') }}">
    </form>
    <div class="sub">Every get_bank_account call — which merchant got which account{{ request('account') ? ' · account #'.request('account') : '' }}.
        @if(request()->query())<a href="{{ route('bank_requests.index') }}" style="color:var(--accent);">{{ __('Clear filters') }}</a>@endif</div>
</div>

<div class="stat-strip">
    <div><div class="k">{{ __('Requests today') }}</div><div class="v">{{ $today }}</div></div>
    <div><div class="k">{{ __('Assigned today') }}</div><div class="v">{{ $todaySuccess }}</div></div>
    <div><div class="k">{{ __('Turned into payin') }}</div><div class="v">{{ $todayUsed }}</div></div>
    <div><div class="k">{{ __('Failed today') }}</div><div class="v">{{ $today - $todaySuccess }}</div></div>
</div>

@if($requests->isEmpty())
    <div class="empty">{{ __('No bank account requests yet.') }}</div>
@else
<div class="table-wrap"><table>
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('Merchant') }}</th><th>{{ __('Bank account') }}</th><th>{{ __('Holder') }}</th><th>{{ __('Status') }}</th><th>{{ __('Payin') }}</th><th>{{ __('IP') }}</th></tr></thead>
    <tbody>
        @foreach($requests as $r)
        <tr>
            <td class="muted">{{ $r->created_at->format('Y-m-d H:i:s') }}</td>
            <td><strong>{{ $r->merchant?->username ?? $r->username }}</strong>
                @unless($r->merchant)<div class="muted">{{ __('unknown user') }}</div>@endunless</td>
            <td>
                @if($r->bankSetting)
                    <a href="{{ route('bank_requests.index', ['account' => $r->bank_setting_id]) }}">#{{ $r->bank_setting_id }} · {{ $r->bankSetting->account_no }}</a>
                    <div class="muted">{{ $r->bankSetting->bank?->name }}</div>
                @else <span class="muted">—</span> @endif
            </td>
            <td>{{ $r->bankSetting?->fullname ?? '—' }}</td>
            <td><span class="tag {{ $r->status }}">{{ __(ucfirst($r->status)) }}</span>
                @if($r->message)<div class="muted">{{ $r->message }}</div>@endif</td>
            <td>@if($r->payin)<a href="#" data-payin="{{ route('payins.details', $r->payin) }}">{{ $r->payin->transaction_no }}</a>@else<span class="muted">—</span>@endif</td>
            <td class="muted">{{ $r->ip_address }}</td>
        </tr>
        @endforeach
    </tbody>
</table></div>
{{ $requests->links() }}
@endif
@endsection
