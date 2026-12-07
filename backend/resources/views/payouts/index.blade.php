@extends('layouts.sidebar')
@section('title', __('Payouts'))

@section('content')
<div class="page-head"><h1>{{ __('Payouts') }}</h1>
    <form method="GET" class="toolbar">
        <select name="status" onchange="this.form.submit()">
            <option value="">{{ __('All status') }}</option>
            @foreach(['pending','success','failed','cancelled'] as $s)
                <option value="{{ $s }}" @selected($status===$s)>{{ __(ucfirst($s)) }}</option>
            @endforeach
        </select>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Txn / ref / account / player') }}">
    </form>
</div>

@if($payouts->isEmpty())
    <div class="empty">{{ __('No payouts found.') }}</div>
@else
<div class="table-wrap">
<table class="txn-table">
    <thead>
        <tr><th>{{ __('Txn No') }}</th><th>{{ __('Merchant') }}</th><th>{{ __('Player') }}</th><th>{{ __('Bank') }}</th><th>{{ __('Account') }}</th>
            <th class="right">{{ __('Amount') }}</th><th class="right">{{ __('Fee') }}</th><th class="right">{{ __('Total') }}</th>
            <th>{{ __('Status') }}</th><th>{{ __('Callback') }}</th><th>{{ __('Created') }}</th><th>{{ __('Processed') }}</th><th class="right"></th></tr>
    </thead>
    <tbody>
        @foreach($payouts as $p)
        <tr>
            <td data-label="Txn No"><a href="#" data-payout="{{ route('payouts.details', $p) }}"><strong>{{ $p->transaction_no }}</strong></a>
                @if($p->reference_no)<div class="muted">{{ $p->reference_no }}</div>@endif</td>
            <td data-label="Merchant">{{ $p->merchant?->username ?? '—' }}
                @if($p->merchant?->name && $p->merchant->name !== $p->merchant->username)<div class="muted">{{ $p->merchant->name }}</div>@endif</td>
            <td data-label="Player">{{ $p->player ?: '—' }}</td>
            <td data-label="Bank">{{ $p->bank?->name ?? $p->bank_code }}<div class="muted">{{ $p->bank_code }}</div></td>
            <td data-label="Account">{{ $p->bank_account }}<div class="muted">{{ $p->bank_owner_name }}</div></td>
            <td data-label="Amount" class="right num"><strong>{{ number_format($p->amount, 2) }}</strong></td>
            <td data-label="Fee" class="right num">{{ $p->fee !== null ? number_format($p->fee, 2) : '—' }}
                @if($p->rate !== null)<div class="muted">{{ number_format($p->rate, 2) }}%</div>@endif</td>
            <td data-label="Total" class="right num">{{ number_format((float) $p->amount + (float) $p->fee, 2) }}</td>
            <td data-label="Status"><span class="tag {{ $p->status }}">{{ __(ucfirst($p->status)) }}</span></td>
            <td data-label="Callback">@include('partials.callback-tag', ['t' => $p])</td>
            <td data-label="Created" class="muted nowrap">{{ $p->created_at->format('Y-m-d H:i') }}</td>
            <td data-label="Processed" class="muted nowrap">@if($p->approved_date){{ $p->approved_date->format('Y-m-d H:i') }}<div>{{ $p->manualUpdateBy?->username ?? __('Auto') }}</div>@else—@endif</td>
            <td class="right">
                <button type="button" class="btn sm {{ $p->status === 'pending' && $canProcess ? '' : 'ghost' }}"
                        data-payout="{{ route('payouts.details', $p) }}">{{ $p->status === 'pending' && $canProcess ? __('Process') : __('View') }}</button>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
</div>
{{ $payouts->links() }}
@endif

@endsection
