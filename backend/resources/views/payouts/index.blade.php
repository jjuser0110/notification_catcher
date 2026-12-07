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
<table>
    <thead>
        <tr><th>{{ __('Txn No') }}</th><th>{{ __('Merchant') }}</th><th>{{ __('Bank') }}</th><th>{{ __('Account') }}</th><th>{{ __('Owner') }}</th>
            <th class="right">{{ __('Amount') }}</th><th class="right">{{ __('Fee') }}</th><th>{{ __('Status') }}</th><th>{{ __('Created') }}</th>
            <th class="right"></th></tr>
    </thead>
    <tbody>
        @foreach($payouts as $p)
        <tr>
            <td><a href="#" data-payout="{{ route('payouts.details', $p) }}"><strong>{{ $p->transaction_no }}</strong></a><div class="muted">{{ $p->reference_no }}</div></td>
            <td>{{ $p->merchant?->username ?? '—' }}</td>
            <td>{{ $p->bank?->name ?? $p->bank_code }} <span class="muted">({{ $p->bank_code }})</span></td>
            <td>{{ $p->bank_account }}</td>
            <td>{{ $p->bank_owner_name }}</td>
            <td class="right num">{{ number_format($p->amount, 2) }}</td>
            <td class="right num">{{ $p->fee !== null ? number_format($p->fee, 2) : '—' }}</td>
            <td><span class="tag {{ $p->status }}">{{ __(ucfirst($p->status)) }}</span></td>
            <td class="muted">{{ $p->created_at->format('Y-m-d H:i') }}</td>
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
