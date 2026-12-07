@extends('layouts.sidebar')
@section('title', 'Bank Accounts')

@section('content')
<div class="page-head"><h1>Bank Accounts</h1>
    <button type="button" class="btn" data-modal-open="bankAccountModal">+ New account</button>
</div>

<div class="modal-overlay {{ $errors->any() ? 'open' : '' }}" id="bankAccountModal">
    <div class="modal">
        <div class="modal-head"><h2>Add bank account</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <form method="POST" action="{{ route('bank_settings.store') }}">
                @csrf
                <div class="row">
                    <div class="field"><label>Bank</label>
                        <select name="bank_id" required>
                            @foreach($banks as $b)<option value="{{ $b->id }}" @selected(old('bank_id') == $b->id)>{{ $b->name }}</option>@endforeach
                        </select></div>
                    <div class="field"><label>Account holder</label><input type="text" name="fullname" value="{{ old('fullname') }}" required></div>
                </div>
                <div class="row">
                    <div class="field"><label>Account number</label><input type="text" name="account_no" value="{{ old('account_no') }}" required></div>
                    <div class="field"><label>Amount / limit</label><input type="number" step="0.01" name="amount" value="{{ old('amount', 0) }}"></div>
                </div>
                <div class="row" style="align-items:center;margin-bottom:16px;">
                    <label style="display:flex;align-items:center;gap:6px;width:auto;"><input type="checkbox" name="for_payin" value="1" checked style="width:auto;"> For payin</label>
                    <label style="display:flex;align-items:center;gap:6px;width:auto;"><input type="checkbox" name="for_payout" value="1" style="width:auto;"> For payout</label>
                    <label style="display:flex;align-items:center;gap:6px;width:auto;"><input type="checkbox" name="is_active" value="1" checked style="width:auto;"> Active</label>
                </div>
                <button class="btn" type="submit">Add account</button>
            </form>
        </div>
    </div>
</div>

@if($settings->isEmpty())
    <div class="panel muted" style="text-align:center;">No bank accounts yet.</div>
@else
<table>
    <thead><tr><th>Bank</th><th>Account</th><th>Holder</th><th class="right">Amount</th><th>Use</th><th>Status</th><th>By</th></tr></thead>
    <tbody>
        @foreach($settings as $s)
        <tr>
            <td data-label="Bank">{{ $s->bank?->name ?? '—' }}</td>
            <td data-label="Account">{{ $s->account_no }}</td>
            <td data-label="Holder">{{ $s->fullname }}</td>
            <td data-label="Amount" class="right">{{ number_format($s->amount,2) }}</td>
            <td data-label="Use" class="muted">{{ $s->for_payin ? 'Payin' : '' }} {{ $s->for_payout ? 'Payout' : '' }}</td>
            <td data-label="Status"><span class="tag {{ $s->is_active ? 'on' : 'off' }}">{{ $s->is_active ? 'Active' : 'Off' }}</span></td>
            <td data-label="By" class="muted">{{ $s->creator?->username ?? '—' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
<div>{{ $settings->links() }}</div>
@endif
@endsection
