@extends('layouts.sidebar')
@section('title', 'Account Logs')

@section('content')
<div class="page-head"><h1>{{ $account->bank?->name }} · {{ $account->account_no }}</h1>
    <a href="{{ route('bank_settings.index') }}" class="btn ghost">Back</a>
    <div class="sub">{{ $account->fullname }} — money-flow ledger</div>
</div>

<div class="stat-strip">
    <div><div class="k">Balance</div><div class="v">{{ number_format($account->amount, 2) }}</div></div>
    <div><div class="k">Today</div><div class="v">{{ number_format($account->daily_amount, 2) }}</div></div>
    <div><div class="k">Today count</div><div class="v">{{ $account->daily_count }}</div></div>
    <div><div class="k">This month</div><div class="v">{{ number_format($account->monthly_amount, 2) }}</div></div>
    <div><div class="k">Month count</div><div class="v">{{ $account->monthly_count }}</div></div>
    <div><div class="k">Last API used</div><div class="v" style="font-size:13px;">{{ $account->last_api_used_time?->format('Y-m-d H:i:s') ?? 'never' }}</div></div>
</div>

@if($logs->isEmpty())
    <div class="empty">No money movements yet.</div>
@else
<div class="table-wrap"><table>
    <thead><tr><th>When</th><th>Type</th><th class="right">Amount</th><th class="right">Before</th><th class="right">After</th><th>Note</th><th>By</th></tr></thead>
    <tbody>
        @foreach($logs as $log)
        <tr>
            <td class="muted">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
            <td><span class="tag {{ $log->type }}">{{ ucfirst($log->type) }}</span></td>
            <td class="right num {{ $log->amount < 0 ? 'neg' : 'pos' }}">{{ $log->amount < 0 ? '' : '+' }}{{ number_format($log->amount, 2) }}</td>
            <td class="right num muted">{{ number_format($log->balance_before, 2) }}</td>
            <td class="right num"><strong>{{ number_format($log->balance_after, 2) }}</strong></td>
            <td>
                @if($log->payin)<a href="{{ route('payins.show', $log->payin) }}">{{ $log->note }}</a>@else{{ $log->note }}@endif
            </td>
            <td class="muted">{{ $log->creator?->username ?? 'system' }}</td>
        </tr>
        @endforeach
    </tbody>
</table></div>
{{ $logs->links() }}
@endif
@endsection
