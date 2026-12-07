{{-- Payout details popup. Open with data-payout="{{ route('payouts.details', $payout) }}" on a link or button. --}}
<div class="modal-overlay" id="payoutModal">
    <div class="modal" style="max-width:760px;">
        <div class="modal-head"><h2 id="po-title">{{ __('Process payout') }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <div id="po-loading" class="muted" style="padding:30px;text-align:center;">{{ __('Loading…') }}</div>
            <div id="po-content" class="po-grid" hidden>
                <div class="po-qr">
                    <div id="po-qr-img"></div>
                    <div class="hint" style="text-align:center;margin-top:8px;">{{ __('Scan with your banking app (FPS)') }}</div>
                    <div class="po-amount"><span>HKD</span> <b id="po-amount-big"></b></div>
                </div>
                <div>
                    <dl class="po-dl">
                        <dt>{{ __('Status') }}</dt><dd><span id="po-status" class="tag"></span></dd>
                        <dt>{{ __('Transaction') }}</dt><dd data-f="transaction_no"></dd>
                        <dt>{{ __('Reference') }}</dt><dd data-f="reference_no"></dd>
                        <dt>{{ __('Merchant') }}</dt><dd data-f="merchant"></dd>
                        <dt>{{ __('Player') }}</dt><dd data-f="player"></dd>
                        <dt>{{ __('Bank') }}</dt><dd data-f="bank"></dd>
                        <dt>{{ __('Account') }}</dt><dd><b data-f="bank_account"></b> <button type="button" class="btn ghost sm" data-copy-field="bank_account">{{ __('Copy') }}</button></dd>
                        <dt>{{ __('Owner') }}</dt><dd><b data-f="bank_owner_name"></b></dd>
                        <dt>{{ __('Amount') }}</dt><dd><b data-f="amount"></b> <button type="button" class="btn ghost sm" data-copy-field="amount">{{ __('Copy') }}</button></dd>
                        <dt>{{ __('Fee') }}</dt><dd data-f="fee"></dd>
                        <dt>{{ __('Created') }}</dt><dd data-f="created_at"></dd>
                        <dt class="po-done">{{ __('Processed') }}</dt><dd class="po-done"><span data-f="approved_date"></span> {{ __('by') }} <span data-f="processed_by"></span></dd>
                    </dl>
                    <details class="po-raw"><summary>{{ __('QR string') }}</summary>
                        <code class="k" data-f="qr_string" style="display:block;margin-top:6px;"></code>
                        <button type="button" class="btn ghost sm" data-copy-field="qr_string" style="margin-top:6px;">{{ __('Copy QR string') }}</button>
                    </details>
                </div>
            </div>
            <div id="po-actions" class="po-actions" hidden>
                <label class="switch" style="flex:1;"><input type="checkbox" id="po-confirm">
                    <span>{{ __('I have transferred this amount') }}<small>{{ __('Required before approving') }}</small></span></label>
                <form method="POST" id="po-reject" onsubmit="return confirm('Reject this payout? It will be marked failed.')">@csrf
                    <button class="btn danger" type="submit">{{ __('Reject') }}</button></form>
                <form method="POST" id="po-approve">@csrf
                    <button class="btn green" type="submit" id="po-approve-btn" disabled>{{ __('Approve') }}</button></form>
            </div>
        </div>
    </div>
</div>
<style>
    /* [hidden] must win over the flex/grid display rules below. */
    #payinModal [hidden], #payoutModal [hidden] { display:none !important; }
    .po-grid { display:grid; grid-template-columns:260px 1fr; gap:20px; align-items:start; }
    .po-grid.po-noqr { grid-template-columns:1fr; }
    .po-qr[hidden], .po-raw[hidden] { display:none !important; }
    @media (max-width:640px) { .po-grid { grid-template-columns:1fr; } }
    .po-qr { background:var(--panel2); border:1px solid var(--line); border-radius:12px; padding:14px; }
    .po-qr #po-qr-img svg { width:100%; height:auto; display:block; border-radius:8px; }
    .po-amount { text-align:center; margin-top:10px; font-size:22px; font-weight:800; font-variant-numeric:tabular-nums; }
    .po-amount span { font-size:13px; color:var(--muted); font-weight:700; }
    .po-dl { display:grid; grid-template-columns:100px 1fr; gap:7px 12px; margin:0; font-size:13px; }
    .po-dl dt { color:var(--muted); font-size:12px; }
    .po-dl [hidden] { display:none !important; }
    .po-dl dd { margin:0; word-break:break-all; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .po-raw { margin-top:12px; font-size:12px; color:var(--muted); }
    .po-raw summary { cursor:pointer; }
    .po-actions { display:flex; gap:10px; align-items:center; margin-top:18px; padding-top:16px; border-top:1px solid var(--line); flex-wrap:wrap; }
    .po-actions form { margin:0; }
    .btn:disabled { opacity:.45; cursor:not-allowed; filter:none; }
</style>
<script>
(function () {
    var modal = document.getElementById('payoutModal');
    var $ = function (s) { return modal.querySelector(s); };
    var current = null;
    var T = {{ \Illuminate\Support\Js::from(['process' => __('Process payout'), 'payout' => __('Payout'), 'loading' => __('Loading…'), 'fail' => __('Could not load this payout.')]) }};

    // Any <a> or <button> with data-payout="<details url>" on any page opens this popup.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('a[data-payout], button[data-payout]') : null;
        if (!btn) return;
        e.preventDefault();
        (function () {
            $('#po-loading').hidden = false; $('#po-loading').textContent = T.loading;
            $('#po-content').hidden = true; $('#po-actions').hidden = true;
            $('#po-confirm').checked = false; $('#po-approve-btn').disabled = true;
            modal.classList.add('open');

            fetch(btn.dataset.payout, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw r; return r.json(); })
                .then(function (d) {
                    current = d;
                    modal.querySelectorAll('[data-f]').forEach(function (el) {
                        var v = d[el.dataset.f]; el.textContent = (v === null || v === undefined || v === '') ? '—' : v;
                    });
                    $('#po-qr-img').innerHTML = d.qr_svg || '<div class="muted" style="padding:40px 0;text-align:center;">No QR string</div>';
                    $('#po-amount-big').textContent = d.amount;
                    var st = $('#po-status'); st.className = 'tag ' + d.status; st.textContent = d.status_label;
                    var pending = d.status === 'pending';
                    $('#po-title').textContent = (pending && d.can_process ? T.process : T.payout) + ' ' + d.transaction_no;
                    modal.querySelectorAll('.po-done').forEach(function (el) { el.hidden = pending; });
                    $('#po-approve').action = d.approve_url; $('#po-reject').action = d.reject_url;
                    var staff = !!d.can_process;
                    modal.querySelector('.po-qr').hidden = !staff;
                    $('#po-content').classList.toggle('po-noqr', !staff);
                    modal.querySelectorAll('.po-raw').forEach(function (el) { el.hidden = !staff; });
                    $('#po-loading').hidden = true; $('#po-content').hidden = false; $('#po-actions').hidden = !(pending && staff);
                })
                .catch(function () { $('#po-loading').textContent = T.fail; });
        })();
    });

    $('#po-confirm').addEventListener('change', function () { $('#po-approve-btn').disabled = !this.checked; });

    modal.querySelectorAll('[data-copy-field]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!current) return;
            var v = String(current[b.dataset.copyField] || '').replace(/,/g, b.dataset.copyField === 'amount' ? '' : ',');
            navigator.clipboard.writeText(v).then(function () {
                var t = b.textContent; b.textContent = 'Copied'; setTimeout(function () { b.textContent = t; }, 1200);
            });
        });
    });
})();
</script>
