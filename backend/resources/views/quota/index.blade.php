@extends('layouts.sidebar')
@section('title', __('Quota'))

@section('content')
<div class="page-head"><h1>{{ __('Quota') }}</h1>
    @if($canConvert)
        <button type="button" class="btn ghost" data-modal-open="convertModal">{{ __('Convert wallet') }}</button>
    @endif
    @if($isAdmin)
        <button type="button" class="btn" data-modal-open="quotaModal">{{ __('+ Top up quota') }}</button>
    @elseif($canTransfer)
        <button type="button" class="btn" data-modal-open="quotaModal">{{ __('+ Transfer quota') }}</button>
    @endif
    <div class="sub">{{ __('Quota is used to submit payouts (amount + fee). It is returned if a payout is rejected.') }}</div>
</div>

<div class="stat-strip">
    @if($isAdmin)
        <div><div class="k">{{ __('Your role') }}</div><div class="v" style="font-size:15px;">{{ __('Can top up any user') }}</div></div>
    @else
        <div><div class="k">{{ __('Your quota') }}</div><div class="v">{{ number_format($me->quota, 2) }}</div></div>
        <div><div class="k">{{ __('Payin wallet') }}</div><div class="v">{{ number_format($me->payin_wallet, 2) }}</div></div>
        <div><div class="k">{{ __('Payout wallet') }}</div><div class="v">{{ number_format($me->payout_wallet, 2) }}</div></div>
    @endif
</div>

@if($isAdmin || $canTransfer)
<div class="modal-overlay {{ $errors->has('to_user_id') || ($errors->has('amount') && ! old('wallet')) ? 'open' : '' }}" id="quotaModal">
    <div class="modal">
        <div class="modal-head"><h2>{{ $isAdmin ? 'Top up quota' : 'Transfer quota' }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            @if($recipients->isEmpty())
                <p class="muted">{{ __('There are no customers or merchants to give quota to yet.') }}</p>
            @else
                <form method="POST" action="{{ route('quota.store') }}">
                    @csrf
                    <div class="field"><label>{{ $isAdmin ? 'Top up for' : 'Transfer to' }}</label>
                        <select name="to_user_id" required>
                            @foreach($recipients as $r)
                                <option value="{{ $r->id }}" @selected(old('to_user_id') == $r->id)>
                                    {{ $r->username }} — {{ __(ucfirst($r->role)) }} (quota {{ number_format($r->quota, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-grid">
                        <div class="field"><label>{{ __('Amount') }}</label>
                            <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('wallet') ? '' : old('amount') }}" required>
                            @unless($isAdmin)<div class="hint">Up to your quota of {{ number_format($me->quota, 2) }}</div>@endunless</div>
                        <div class="field"><label>{{ __('Note (optional)') }}</label>
                            <input type="text" name="note" value="{{ old('note') }}" maxlength="255"></div>
                    </div>
                    <button class="btn" type="submit">{{ $isAdmin ? 'Top up' : 'Transfer' }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endif

@if($canConvert)
<div class="modal-overlay {{ (old('wallet') || old('source_id')) && $errors->any() ? 'open' : '' }}" id="convertModal">
    <div class="modal">
        <div class="modal-head"><h2>{{ __('Convert wallet to quota') }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <form method="POST" action="{{ route('quota.convert') }}" id="convertForm">
                @csrf
                @php($oldSource = (int) old('source_id', $me->id))
                @if($convertSources->count() > 1)
                <div class="field"><label>{{ __('From') }}</label>
                    <select name="source_id" id="cv-source" required>
                        @foreach($convertSources as $src)
                            <option value="{{ $src->id }}" @selected($oldSource === $src->id)
                                data-payin="{{ number_format($src->payin_wallet, 2, '.', '') }}"
                                data-payout="{{ number_format($src->payout_wallet, 2, '.', '') }}"
                                data-all="{{ number_format(min($src->payin_wallet + $src->payout_wallet, $src->all_wallet), 2, '.', '') }}">
                                {{ $src->id === $me->id ? __('My wallets') : $src->username.($src->name && $src->name !== $src->username ? ' — '.$src->name : '') }}
                            </option>
                        @endforeach
                    </select>
                    <div class="hint">{{ __('The quota always goes to your account; transfer it to a merchant afterwards.') }}</div>
                </div>
                @else
                    <input type="hidden" name="source_id" value="{{ $me->id }}">
                @endif
                @php($self = $convertSources->firstWhere('id', $me->id) ?? $me)
                <div class="form-grid">
                    <div class="field"><label>{{ __('From wallet') }}</label>
                        <select name="wallet" id="cv-wallet" required>
                            <option value="payin" @selected(old('wallet') === 'payin') data-label="{{ __('Payin wallet') }}">{{ __('Payin wallet') }} ({{ number_format($self->payin_wallet, 2) }})</option>
                            <option value="payout" @selected(old('wallet') === 'payout') data-label="{{ __('Payout wallet') }}">{{ __('Payout wallet') }} ({{ number_format($self->payout_wallet, 2) }})</option>
                            <option value="all" @selected(old('wallet') === 'all') data-label="{{ __('All wallet') }}">{{ __('All wallet') }} ({{ number_format(min($self->payin_wallet + $self->payout_wallet, $self->all_wallet), 2) }})</option>
                        </select></div>
                    <div class="field"><label>{{ __('Amount') }}</label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="cv-amount" value="{{ old('wallet') ? old('amount') : '' }}" required>
                        <button type="button" class="btn ghost sm" id="cv-max" style="margin-top:6px;">{{ __('Use max') }}</button></div>
                </div>
                <div class="hint" style="margin:-4px 0 12px;">{{ __('All wallet uses the payin wallet first, then the payout wallet.') }}</div>
                <button class="btn" type="submit">{{ __('Convert to quota') }}</button>
            </form>
            <script>
            (function () {
                var src = document.getElementById('cv-source'), wal = document.getElementById('cv-wallet'),
                    amt = document.getElementById('cv-amount'), max = document.getElementById('cv-max');
                var fmt = function (v) { return Number(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
                var balances = function () {
                    var o = src ? src.options[src.selectedIndex] : null;
                    return o ? { payin: o.dataset.payin, payout: o.dataset.payout, all: o.dataset.all } : null;
                };
                var refresh = function () {
                    var b = balances(); if (!b) return;
                    [].forEach.call(wal.options, function (opt) { opt.textContent = opt.dataset.label + ' (' + fmt(b[opt.value]) + ')'; });
                };
                if (src) { src.addEventListener('change', refresh); refresh(); }
                max.addEventListener('click', function () {
                    var b = balances();
                    var v = b ? b[wal.value] : (wal.options[wal.selectedIndex].textContent.match(/\(([\d,.]+)\)/) || [, '0'])[1].replace(/,/g, '');
                    amt.value = Number(v).toFixed(2);
                });
            })();
            </script>
        </div>
    </div>
</div>
@endif

<div class="page-head" style="margin-top:4px;"><h1 style="font-size:15px;">{{ __('Quota history') }}</h1>
    <form method="GET" class="toolbar">
        <select name="type" onchange="this.form.submit()">
            <option value="">{{ __('All types') }}</option>
            @foreach(\App\Models\QuotaLog::LABELS as $k => $label)
                <option value="{{ $k }}" @selected($type === $k)>{{ __($label) }}</option>
            @endforeach
        </select>
    </form>
</div>

@if($logs->isEmpty())
    <div class="empty">{{ __('No quota movements yet.') }}</div>
@else
<div class="table-wrap"><table>
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('Type') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th><th class="right">{{ __('Amount') }}</th><th class="right">{{ __('Balance after') }}</th><th>{{ __('Note') }}</th><th>{{ __('By') }}</th></tr></thead>
    <tbody>
        @foreach($logs as $log)
        <tr>
            <td class="muted">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
            <td><span class="tag {{ $log->amount < 0 ? 'payout' : 'on' }}">{{ $log->label() }}</span></td>
            <td>{{ $log->type === 'topup' ? 'Admin' : ($log->fromUser?->username ?? '—') }}</td>
            <td><strong>{{ $log->toUser?->username ?? '—' }}</strong></td>
            <td class="right num {{ $log->amount < 0 ? 'neg' : 'pos' }}">{{ $log->amount < 0 ? '' : '+' }}{{ number_format($log->amount, 2) }}</td>
            <td class="right num">{{ $log->to_balance_after !== null ? number_format($log->to_balance_after, 2) : '—' }}</td>
            <td class="muted">{{ $log->note ?? '—' }}</td>
            <td class="muted">{{ $log->creator?->username ?? '—' }}</td>
        </tr>
        @endforeach
    </tbody>
</table></div>
{{ $logs->links() }}
@endif
@endsection
