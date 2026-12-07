@extends('layouts.sidebar')
@section('title', 'Payouts')

@section('content')
<div class="page-head"><h1>Payouts</h1>
    <form method="GET" class="toolbar">
        <select name="status" onchange="this.form.submit()">
            <option value="">All status</option>
            @foreach(['pending','success','failed','cancelled'] as $s)
                <option value="{{ $s }}" @selected($status===$s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Txn / ref / account / player">
    </form>
</div>

@if($payouts->isEmpty())
    <div class="empty">No payouts found.</div>
@else
<div class="table-wrap">
<table>
    <thead>
        <tr><th>Txn No</th><th>Merchant</th><th>Bank</th><th>Account</th><th>Owner</th>
            <th class="right">Amount</th><th class="right">Fee</th><th>Status</th><th>Created</th></tr>
    </thead>
    <tbody>
        @foreach($payouts as $p)
        <tr>
            <td><strong>{{ $p->transaction_no }}</strong><div class="muted">{{ $p->reference_no }}</div></td>
            <td>{{ $p->merchant?->username ?? '—' }}</td>
            <td>{{ $p->bank?->name ?? $p->bank_code }} <span class="muted">({{ $p->bank_code }})</span></td>
            <td>{{ $p->bank_account }}</td>
            <td>{{ $p->bank_owner_name }}</td>
            <td class="right num">{{ number_format($p->amount, 2) }}</td>
            <td class="right num">{{ $p->fee !== null ? number_format($p->fee, 2) : '—' }}</td>
            <td><span class="tag {{ $p->status }}">{{ ucfirst($p->status) }}</span></td>
            <td class="muted">{{ $p->created_at->format('Y-m-d H:i') }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
</div>
{{ $payouts->links() }}
@endif
@endsection
