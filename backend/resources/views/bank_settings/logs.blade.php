@extends('layouts.sidebar')
@section('title', __('Account Logs'))

@section('content')
<div class="page-head"><h1>{{ $account->bank?->name }} · {{ $account->account_no }}</h1>
    <a href="{{ route('bank_settings.index') }}" class="btn ghost">{{ __('Back') }}</a>
    <div class="sub">{{ $account->fullname }} — money-flow ledger</div>
</div>

<div class="stat-strip">
    <div><div class="k">{{ __('Balance') }}</div><div class="v">{{ number_format($account->amount, 2) }}</div></div>
    <div><div class="k">{{ __('Today') }}</div><div class="v">{{ number_format($account->daily_amount, 2) }}</div></div>
    <div><div class="k">{{ __('Today count') }}</div><div class="v">{{ $account->daily_count }}</div></div>
    <div><div class="k">{{ __('This month') }}</div><div class="v">{{ number_format($account->monthly_amount, 2) }}</div></div>
    <div><div class="k">{{ __('Month count') }}</div><div class="v">{{ $account->monthly_count }}</div></div>
    <div><div class="k">{{ __('Last API used') }}</div><div class="v" style="font-size:13px;">{{ $account->last_api_used_time?->format('Y-m-d H:i:s') ?? 'never' }}</div></div>
</div>

@if($logs->isEmpty())
    <div class="empty">{{ __('No money movements yet.') }}</div>
@else
<div class="table-wrap"><table>
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('Type') }}</th><th class="right">{{ __('Amount') }}</th><th class="right">{{ __('Before') }}</th><th class="right">{{ __('After') }}</th><th>{{ __('Note') }}</th><th>{{ __('By') }}</th></tr></thead>
    <tbody>
        @foreach($logs as $log)
        <tr>
            <td class="muted">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
            <td><span class="tag {{ $log->type }}">{{ __(ucfirst($log->type)) }}</span></td>
            <td class="right num {{ $log->amount < 0 ? 'neg' : 'pos' }}">{{ $log->amount < 0 ? '' : '+' }}{{ number_format($log->amount, 2) }}</td>
            <td class="right num muted">{{ number_format($log->balance_before, 2) }}</td>
            <td class="right num"><strong>{{ number_format($log->balance_after, 2) }}</strong></td>
            <td>
                @if($log->payin)<a href="#" data-payin="{{ route('payins.details', $log->payin) }}">{{ $log->note }}</a>@else{{ $log->note }}@endif
            </td>
            <td class="muted">{{ $log->creator?->username ?? 'system' }}</td>
        </tr>
        @endforeach
    </tbody>
</table></div>
{{ $logs->links() }}
@endif
@endsection
