@extends('layouts.sidebar')
@section('title', __('Payins'))

@section('content')
<div class="page-head"><h1>{{ __('Payins') }}</h1>
    <form method="GET" class="inline-form">
        <select name="status" onchange="this.form.submit()" style="width:auto;display:inline-block;">
            <option value="">{{ __('All status') }}</option>
            @foreach(['pending','success','failed','cancelled'] as $s)
                <option value="{{ $s }}" @selected($status===$s)>{{ __(ucfirst($s)) }}</option>
            @endforeach
        </select>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Txn / ref / player') }}" style="width:200px;display:inline-block;">
    </form>
</div>

@if($payins->isEmpty())
    <div class="empty">{{ __('No payins found.') }}</div>
@else
<div class="table-wrap"><table>
    <thead>
        <tr><th>{{ __('Txn No') }}</th><th>{{ __('Merchant') }}</th><th class="right">{{ __('Amount') }}</th><th class="right">{{ __('Rate') }}</th>
            <th class="right">{{ __('Nett') }}</th><th>{{ __('Status') }}</th><th>{{ __('Created') }}</th><th class="right"></th></tr>
    </thead>
    <tbody>
        @foreach($payins as $p)
        <tr>
            <td data-label="Txn No"><a href="#" data-payin="{{ route('payins.details', $p) }}">{{ $p->transaction_no }}</a>
                @if($p->reference_no)<div class="muted">{{ $p->reference_no }}</div>@endif</td>
            <td data-label="Merchant">{{ $p->merchant->username }}</td>
            <td data-label="Amount" class="right">{{ number_format($p->amount,2) }}</td>
            <td data-label="Rate" class="right">{{ $p->rate !== null ? number_format($p->rate,2) : '—' }}</td>
            <td data-label="Nett" class="right">{{ $p->nett_amount !== null ? number_format($p->nett_amount,2) : '—' }}</td>
            <td data-label="Status"><span class="tag {{ $p->status }}">{{ __(ucfirst($p->status)) }}</span></td>
            <td data-label="Created" class="muted">{{ $p->created_at->diffForHumans() }}</td>
            <td class="right actions">
                <button type="button" class="btn sm {{ $p->status === 'pending' && $canProcess ? '' : 'ghost' }}"
                        data-payin="{{ route('payins.details', $p) }}">{{ $p->status === 'pending' && $canProcess ? __('Process') : __('View') }}</button>
            </td>
        </tr>
        @endforeach
    </tbody>
</table></div>
<div>{{ $payins->links() }}</div>
@endif

@endsection
