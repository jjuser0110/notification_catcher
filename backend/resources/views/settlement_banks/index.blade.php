@extends('layouts.sidebar')
@section('title', __('Customer Banks'))

@section('content')
<div class="page-head"><h1>{{ __('Customer Banks') }}</h1>
    @if($isOwner)
        <a href="{{ route('settlements.create') }}" class="btn ghost">{{ __('New settlement') }}</a>
        <button type="button" class="btn" data-modal-open="settlementBankModal">{{ __('+ New bank') }}</button>
    @else
        <form method="GET" class="toolbar">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Customer / account / holder') }}">
        </form>
    @endif
    <div class="sub">{{ $isOwner ? 'Your bank accounts — settlements are paid to these.' : 'Bank accounts customers use to receive settlements.' }}</div>
</div>

@if($isOwner)
<div class="modal-overlay {{ $errors->any() ? 'open' : '' }}" id="settlementBankModal">
    <div class="modal">
        <div class="modal-head"><h2>{{ __('Add bank') }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <form method="POST" action="{{ route('settlement_banks.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field"><label>{{ __('Bank') }}</label>
                        <select name="bank_id" required>
                            @foreach($banksList as $b)<option value="{{ $b->id }}" @selected(old('bank_id') == $b->id)>{{ $b->name }}{{ $b->code ? ' ('.$b->code.')' : '' }}</option>@endforeach
                        </select></div>
                    <div class="field"><label>{{ __('Account holder name') }}</label>
                        <input type="text" name="fullname" value="{{ old('fullname') }}" required></div>
                </div>
                <div class="field"><label>{{ __('Account number') }}</label>
                    <input type="text" name="account_no" value="{{ old('account_no') }}" required></div>
                <button class="btn" type="submit">{{ __('Add bank') }}</button>
            </form>
        </div>
    </div>
</div>
@endif

@if($settlementBanks->isEmpty())
    <div class="empty">{{ $isOwner ? 'No banks yet — add one to start doing settlements.' : 'No customer banks yet.' }}</div>
@else
<div class="table-wrap"><table>
    <thead><tr>
        @unless($isOwner)<th>{{ __('Customer') }}</th>@endunless
        <th>{{ __('Bank') }}</th><th>{{ __('Account name') }}</th><th>{{ __('Account no') }}</th><th>{{ __('Status') }}</th><th>{{ __('Added') }}</th><th class="right"></th>
    </tr></thead>
    <tbody>
        @foreach($settlementBanks as $sb)
        <tr>
            @unless($isOwner)<td><strong>{{ $sb->user?->username ?? '—' }}</strong></td>@endunless
            <td>{{ $sb->bank?->name ?? '—' }}</td>
            <td>{{ $sb->fullname }}</td>
            <td>{{ $sb->account_no }}</td>
            <td><span class="tag {{ $sb->is_active ? 'on' : 'off' }}">{{ __($sb->is_active ? 'Active' : 'Off') }}</span></td>
            <td class="muted">{{ $sb->created_at->format('Y-m-d') }}</td>
            <td class="right">
                @if($isOwner)
                    <form method="POST" action="{{ route('settlement_banks.destroy', $sb) }}" class="inline-form">
                        @csrf @method('DELETE')
                        <button class="btn sm danger" onclick="return confirm('Remove this bank?')">{{ __('Remove') }}</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('settlement_banks.toggle', $sb) }}" class="inline-form">@csrf
                        <button class="btn sm {{ $sb->is_active ? 'danger' : 'green' }}">{{ __($sb->is_active ? 'Disable' : 'Enable') }}</button>
                    </form>
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
</table></div>
{{ $settlementBanks->links() }}
@endif
@endsection
