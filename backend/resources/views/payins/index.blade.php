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
            <td data-label="Txn No"><a href="{{ route('payins.show', $p) }}">{{ $p->transaction_no }}</a>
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

<div class="modal-overlay" id="payinModal">
    <div class="modal" style="max-width:720px;">
        <div class="modal-head"><h2 id="pi-title">{{ __('Payin') }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <div id="pi-loading" class="muted" style="padding:30px;text-align:center;">{{ __('Loading…') }}</div>
            <div id="pi-content" hidden>
                <div class="pi-hero">
                    <div><div class="muted" style="font-size:12px;">{{ __('Amount') }}</div><div class="pi-amt">HKD <b data-f="amount"></b></div></div>
                    <span id="pi-status" class="tag"></span>
                </div>
                <div class="pi-cols">
                    <dl class="po-dl">
                        <dt>{{ __('Transaction') }}</dt><dd data-f="transaction_no"></dd>
                        <dt>{{ __('Reference') }}</dt><dd data-f="reference_no"></dd>
                        <dt>{{ __('Merchant') }}</dt><dd data-f="merchant"></dd>
                        <dt>{{ __('Player') }}</dt><dd data-f="player"></dd>
                        <dt>{{ __('Bank') }}</dt><dd data-f="bank"></dd>
                        <dt>{{ __('Holder') }}</dt><dd data-f="bank_owner"></dd>
                        <dt>{{ __('Created') }}</dt><dd data-f="created_at"></dd>
                        <dt class="pi-done">{{ __('Processed') }}</dt><dd class="pi-done"><span data-f="approved_date"></span> {{ __('by') }} <span data-f="processed_by"></span></dd>
                    </dl>
                    <dl class="po-dl">
                        <dt>{{ __('Rate') }}</dt><dd data-f="rate"></dd>
                        <dt>{{ __('Nett') }}</dt><dd data-f="nett_amount"></dd>
                        <dt>{{ __('Callback') }}</dt><dd><span id="pi-notify" class="tag"></span> <span class="muted" id="pi-attempts"></span></dd>
                        <dt>{{ __('Callback URL') }}</dt><dd><code class="k" data-f="callback_url"></code></dd>
                        <dt class="pi-staff">IP</dt><dd class="pi-staff" data-f="ip_address"></dd>
                    </dl>
                </div>
                <details class="po-raw" id="pi-resp-wrap"><summary>{{ __('Last callback response') }}</summary>
                    <code class="k" data-f="callback_response" style="display:block;margin-top:6px;white-space:pre-wrap;"></code></details>
                <div id="pi-splits-wrap" style="margin-top:14px;" hidden>
                    <div class="muted" style="font-size:12px;margin-bottom:6px;">{{ __('Wallet split') }}</div>
                    <table class="pi-splits"><tbody id="pi-splits"></tbody></table>
                </div>
            </div>
            <div id="pi-actions" class="po-actions" hidden>
                <label class="switch" style="flex:1;" id="pi-confirm-wrap"><input type="checkbox" id="pi-confirm">
                    <span>{{ __('I have received this amount') }}<small>{{ __('Required before approving') }}</small></span></label>
                <form method="POST" id="pi-reject" onsubmit="return confirm(@js(__('Reject this payin? It will be marked failed and the merchant notified.')))">@csrf
                    <button class="btn danger" type="submit">{{ __('Reject') }}</button></form>
                <form method="POST" id="pi-approve">@csrf
                    <button class="btn green" type="submit" id="pi-approve-btn" disabled>{{ __('Approve & callback') }}</button></form>
                <form method="POST" id="pi-callback">@csrf
                    <button class="btn" type="submit">{{ __('Send callback') }}</button></form>
            </div>
        </div>
    </div>
</div>
<style>
    .pi-hero { display:flex; justify-content:space-between; align-items:center; background:var(--panel2); border:1px solid var(--line);
        border-radius:12px; padding:12px 16px; margin-bottom:14px; }
    .pi-amt { font-size:22px; font-weight:800; font-variant-numeric:tabular-nums; }
    .pi-amt { color:var(--muted); font-size:13px; } .pi-amt b { color:var(--text); font-size:22px; }
    .pi-cols { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
    @media (max-width:640px) { .pi-cols { grid-template-columns:1fr; } }
    .po-dl { display:grid; grid-template-columns:100px 1fr; gap:7px 12px; margin:0; font-size:13px; }
    .po-dl dt { color:var(--muted); font-size:12px; }
    .po-dl [hidden] { display:none !important; }
    .po-dl dd { margin:0; word-break:break-all; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .po-raw { margin-top:12px; font-size:12px; color:var(--muted); }
    .po-raw summary { cursor:pointer; }
    .po-actions { display:flex; gap:10px; align-items:center; margin-top:18px; padding-top:16px; border-top:1px solid var(--line); flex-wrap:wrap; }
    .po-actions form { margin:0; } .po-actions [hidden] { display:none !important; }
    .pi-splits { width:100%; font-size:12.5px; } .pi-splits td { padding:5px 8px; border-top:1px solid var(--line); }
    .btn:disabled { opacity:.45; cursor:not-allowed; filter:none; }
</style>
<script>
(function () {
    var modal = document.getElementById('payinModal');
    var $ = function (s) { return modal.querySelector(s); };
    var T = {{ \Illuminate\Support\Js::from(['payin' => __('Payin'), 'process' => __('Process payin'), 'none' => __('Not sent'), 'attempts' => __('attempts'), 'fail' => __('Could not load this payin.'), 'loading' => __('Loading…'), 'success' => __('Delivered'), 'failed' => __('Failed')]) }};
    var esc = function (v) { var d = document.createElement('div'); d.textContent = v == null ? '—' : v; return d.innerHTML; };

    document.querySelectorAll('[data-payin]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            $('#pi-loading').hidden = false; $('#pi-loading').textContent = T.loading;
            $('#pi-content').hidden = true; $('#pi-actions').hidden = true;
            $('#pi-confirm').checked = false; $('#pi-approve-btn').disabled = true;
            modal.classList.add('open');

            fetch(btn.dataset.payin, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw r; return r.json(); })
                .then(function (d) {
                    modal.querySelectorAll('[data-f]').forEach(function (el) {
                        var v = d[el.dataset.f]; el.textContent = (v === null || v === undefined || v === '') ? '—' : v;
                    });
                    var pending = d.status === 'pending';
                    var st = $('#pi-status'); st.className = 'tag ' + d.status; st.textContent = d.status_label;
                    var nt = $('#pi-notify'); nt.className = 'tag ' + (d.notify_status || '');
                    nt.textContent = d.notify_status ? T[d.notify_status] || d.notify_status : T.none;
                    $('#pi-attempts').textContent = d.callback_attempt ? '(' + d.callback_attempt + ' ' + T.attempts + ')' : '';
                    $('#pi-resp-wrap').hidden = !d.callback_response;
                    $('#pi-title').textContent = (pending && d.can_process ? T.process : T.payin) + ' ' + d.transaction_no;
                    modal.querySelectorAll('.pi-done').forEach(function (el) { el.hidden = pending; });
                    modal.querySelectorAll('.pi-staff').forEach(function (el) { el.hidden = !d.can_process; });
                    $('#pi-splits').innerHTML = d.splits.map(function (s) {
                        return '<tr><td>' + esc(s.user) + ' <span class="muted">' + esc(s.role) + '</span></td><td class="right">' + esc(s.rate) + '</td><td class="right"><b>' + esc(s.amount) + '</b></td></tr>';
                    }).join('');
                    $('#pi-splits-wrap').hidden = !d.splits.length;
                    if (d.can_process) {
                        $('#pi-approve').action = d.approve_url; $('#pi-reject').action = d.reject_url; $('#pi-callback').action = d.callback_url_send;
                        $('#pi-confirm-wrap').hidden = !pending; $('#pi-approve').hidden = !pending; $('#pi-reject').hidden = !pending;
                        $('#pi-callback').hidden = pending || !d.callback_url;
                    }
                    $('#pi-loading').hidden = true; $('#pi-content').hidden = false;
                    $('#pi-actions').hidden = !d.can_process || (!pending && !d.callback_url);
                })
                .catch(function () { $('#pi-loading').textContent = T.fail; });
        });
    });

    $('#pi-confirm').addEventListener('change', function () { $('#pi-approve-btn').disabled = !this.checked; });
})();
</script>
@endsection
