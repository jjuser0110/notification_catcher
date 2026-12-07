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
<div class="table-wrap"><table class="txn-table">
    <thead>
        <tr><th>{{ __('Txn No') }}</th><th>{{ __('Merchant') }}</th><th>{{ __('Player') }}</th><th>{{ __('Bank') }}</th>
            <th class="right">{{ __('Amount') }}</th><th class="right">{{ __('Rate') }}</th><th class="right">{{ __('Nett') }}</th>
            <th>{{ __('Status') }}</th><th>{{ __('Callback') }}</th><th>{{ __('Created') }}</th><th>{{ __('Processed') }}</th><th class="right"></th></tr>
    </thead>
    <tbody>
        @foreach($payins as $p)
        <tr>
            <td data-label="Txn No"><a href="#" data-payin="{{ route('payins.details', $p) }}"><strong>{{ $p->transaction_no }}</strong></a>
                @if($p->reference_no)<div class="muted">{{ $p->reference_no }}</div>@endif</td>
            <td data-label="Merchant">{{ $p->merchant?->username ?? '—' }}
                @if($p->merchant?->name && $p->merchant->name !== $p->merchant->username)<div class="muted">{{ $p->merchant->name }}</div>@endif</td>
            <td data-label="Player">{{ $p->player ?: '—' }}</td>
            <td data-label="Bank">@if($p->bankSetting){{ $p->bankSetting->bank?->name }}<div class="muted">{{ $p->bankSetting->account_no }}</div>@else<span class="muted">—</span>@endif</td>
            <td data-label="Amount" class="right num"><strong>{{ number_format($p->amount, 2) }}</strong></td>
            <td data-label="Rate" class="right num">{{ $p->rate !== null ? number_format($p->rate, 2).'%' : '—' }}</td>
            <td data-label="Nett" class="right num">{{ $p->nett_amount !== null ? number_format($p->nett_amount, 2) : '—' }}</td>
            <td data-label="Status"><span class="tag {{ $p->status }}">{{ __(ucfirst($p->status)) }}</span></td>
            <td data-label="Callback">@include('partials.callback-tag', ['t' => $p])</td>
            <td data-label="Created" class="muted nowrap">{{ $p->created_at->format('Y-m-d H:i') }}</td>
            <td data-label="Processed" class="muted nowrap">@if($p->approved_date){{ $p->approved_date->format('Y-m-d H:i') }}<div>{{ $p->manualUpdateBy?->username ?? __('Auto') }}</div>@else—@endif</td>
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
