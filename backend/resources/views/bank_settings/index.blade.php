@extends('layouts.sidebar')
@section('title', __('Bank Accounts'))

@section('content')
<div class="page-head"><h1>{{ __('Bank Accounts') }}</h1>
    <button type="button" class="btn" data-modal-open="bankAccountModal">{{ __('+ New account') }}</button>
</div>

<div class="modal-overlay {{ $errors->any() ? 'open' : '' }}" id="bankAccountModal">
    <div class="modal">
        <div class="modal-head"><h2>{{ __('Add bank account') }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <form method="POST" action="{{ route('bank_settings.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field"><label>{{ __('Bank') }}</label>
                        <select name="bank_id" required>
                            @foreach($banks as $b)<option value="{{ $b->id }}" @selected(old('bank_id') == $b->id)>{{ $b->name }}{{ $b->code ? ' ('.$b->code.')' : '' }}</option>@endforeach
                        </select></div>
                    <div class="field"><label>{{ __('Account holder') }}</label><input type="text" name="fullname" value="{{ old('fullname') }}" required></div>
                    <div class="field"><label>{{ __('Account number') }}</label><input type="text" name="account_no" value="{{ old('account_no') }}" required placeholder="+852-XXXXXXXX"></div>
                    <div class="field"><label>{{ __('Capital') }}</label><input type="number" step="0.01" min="0" name="amount" value="{{ old('amount', 0) }}">
                        <div class="hint">{{ __('Opening balance, logged as capital') }}</div></div>
                </div>
                <div class="switches">
                    <label class="switch"><input type="checkbox" name="for_payin" value="1" checked><span>{{ __('Payin') }}</span></label>
                    <label class="switch"><input type="checkbox" name="for_payout" value="1"><span>{{ __('Payout') }}</span></label>
                    <label class="switch"><input type="checkbox" name="is_active" value="1" checked><span>{{ __('Active') }}</span></label>
                </div>
                <button class="btn" type="submit">{{ __('Add account') }}</button>
            </form>
        </div>
    </div>
</div>

@if($settings->isEmpty())
    <div class="empty">{{ __('No bank accounts yet.') }}</div>
@else
<div class="table-wrap"><table>
    <thead><tr>
        <th>#</th><th>{{ __('Bank') }}</th><th>{{ __('Account') }}</th><th>{{ __('Holder') }}</th><th class="right">{{ __('Balance') }}</th>
        <th class="right">{{ __('Today') }}</th><th class="right">{{ __('Today #') }}</th><th class="right">{{ __('Month') }}</th><th class="right">{{ __('Month #') }}</th>
        <th>{{ __('Last API used') }}</th><th>{{ __('Use') }}</th><th>{{ __('Status') }}</th><th class="right"></th>
    </tr></thead>
    <tbody>
        @foreach($settings as $s)
        <tr>
            <td class="muted">{{ $s->id }}</td>
            <td>{{ $s->bank?->name ?? '—' }}</td>
            <td><strong>{{ $s->account_no }}</strong></td>
            <td>{{ $s->fullname }}</td>
            <td class="right num"><strong>{{ number_format($s->amount, 2) }}</strong></td>
            <td class="right num">{{ number_format($s->daily_amount, 2) }}</td>
            <td class="right num">{{ $s->daily_count }}</td>
            <td class="right num">{{ number_format($s->monthly_amount, 2) }}</td>
            <td class="right num">{{ $s->monthly_count }}</td>
            <td class="muted">{{ $s->last_api_used_time?->format('Y-m-d H:i:s') ?? 'never' }}</td>
            <td class="muted">{{ trim(($s->for_payin ? 'Payin ' : '').($s->for_payout ? 'Payout' : '')) ?: '—' }}</td>
            <td><span class="tag {{ $s->is_active ? 'on' : 'off' }}">{{ __($s->is_active ? 'Active' : 'Off') }}</span></td>
            <td class="right">
                <a href="{{ route('bank_settings.logs', $s) }}" class="btn ghost sm">{{ __('Logs') }}</a>
                <a href="{{ route('bank_requests.index', ['account' => $s->id]) }}" class="btn ghost sm">{{ __('Requests') }}</a>
                <button type="button" class="btn ghost sm" data-modal-open="editAccount{{ $s->id }}">{{ __('Edit') }}</button>
            </td>
        </tr>
        @endforeach
    </tbody>
</table></div>
{{ $settings->links() }}

@foreach($settings as $s)
<div class="modal-overlay" id="editAccount{{ $s->id }}">
    <div class="modal">
        <div class="modal-head"><h2>Edit account #{{ $s->id }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <form method="POST" action="{{ route('bank_settings.update', $s) }}">
                @csrf @method('PUT')
                <div class="form-grid">
                    <div class="field"><label>{{ __('Bank') }}</label>
                        <select name="bank_id" required>
                            @foreach($banks as $b)<option value="{{ $b->id }}" @selected($s->bank_id == $b->id)>{{ $b->name }}</option>@endforeach
                        </select></div>
                    <div class="field"><label>{{ __('Account holder') }}</label><input type="text" name="fullname" value="{{ $s->fullname }}" required></div>
                    <div class="field"><label>{{ __('Account number') }}</label><input type="text" name="account_no" value="{{ $s->account_no }}" required></div>
                    <div class="field"><label>{{ __('Balance') }}</label><input type="number" step="0.01" min="0" name="amount" value="{{ $s->amount }}">
                        <div class="hint">{{ __('A change is logged as an adjustment') }}</div></div>
                </div>
                <div class="switches">
                    <label class="switch"><input type="checkbox" name="for_payin" value="1" @checked($s->for_payin)><span>{{ __('Payin') }}</span></label>
                    <label class="switch"><input type="checkbox" name="for_payout" value="1" @checked($s->for_payout)><span>{{ __('Payout') }}</span></label>
                    <label class="switch"><input type="checkbox" name="is_active" value="1" @checked($s->is_active)><span>{{ __('Active') }}</span></label>
                </div>
                <button class="btn" type="submit">{{ __('Save changes') }}</button>
            </form>
        </div>
    </div>
</div>
@endforeach
@endif
@endsection
