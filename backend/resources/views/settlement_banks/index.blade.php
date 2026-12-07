@extends('layouts.sidebar')
@section('title', 'Settlement Banks')

@section('content')
<div class="page-head"><h1>Settlement Banks</h1>
    <button type="button" class="btn" data-modal-open="settlementBankModal">+ New settlement bank</button>
</div>

<div class="modal-overlay {{ $errors->any() ? 'open' : '' }}" id="settlementBankModal">
    <div class="modal">
        <div class="modal-head"><h2>Add settlement bank</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <form method="POST" action="{{ route('settlement_banks.store') }}">
                @csrf
                <div class="row">
                    <div class="field"><label>Bank</label>
                        <select name="bank_id" required>
                            @foreach($banksList as $b)<option value="{{ $b->id }}" @selected(old('bank_id') == $b->id)>{{ $b->name }}</option>@endforeach
                        </select></div>
                    <div class="field"><label>Account holder name</label>
                        <input type="text" name="fullname" value="{{ old('fullname') }}" required></div>
                </div>
                <div class="field"><label>Account number</label>
                    <input type="text" name="account_no" value="{{ old('account_no') }}" required></div>
                <button class="btn" type="submit">Add settlement bank</button>
            </form>
        </div>
    </div>
</div>

@if($settlementBanks->isEmpty())
    <div class="panel muted" style="text-align:center;">No settlement banks yet.</div>
@else
<table>
    <thead><tr><th>Bank</th><th>Account name</th><th>Account no</th><th>Status</th><th class="right"></th></tr></thead>
    <tbody>
        @foreach($settlementBanks as $sb)
        <tr>
            <td data-label="Bank">{{ $sb->bank->name }}</td>
            <td data-label="Account name">{{ $sb->fullname }}</td>
            <td data-label="Account no">{{ $sb->account_no }}</td>
            <td data-label="Status"><span class="tag {{ $sb->is_active ? 'on' : 'off' }}">{{ $sb->is_active ? 'Active' : 'Off' }}</span></td>
            <td class="right actions">
                <form method="POST" action="{{ route('settlement_banks.destroy', $sb) }}" class="inline-form">
                    @csrf @method('DELETE')
                    <button class="btn sm danger" onclick="return confirm('Remove this bank?')">Remove</button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table>
@endif
@endsection
