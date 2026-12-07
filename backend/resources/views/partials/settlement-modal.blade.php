{{-- Settlement details popup. Open with data-settlement="{{ route('settlements.details', $settlement) }}" on a link or button.
     Staff opening a pending settlement marks it "processing"; approve / reject only happen here. --}}
<div class="modal-overlay" id="settlementModal">
    <div class="modal" style="max-width:680px;">
        <div class="modal-head"><h2 id="st-title">{{ __('Settlement') }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <div id="st-loading" class="muted" style="padding:30px;text-align:center;">{{ __('Loading…') }}</div>
            <div id="st-content" hidden>
                <div class="st-hero">
                    <div><div class="muted" style="font-size:12px;">{{ __('Total') }}</div><div class="st-amt">MYR <b data-f="total_amount"></b></div></div>
                    <span id="st-status" class="tag"></span>
                </div>
                <div class="st-cols">
                    <dl class="st-dl">
                        <dt>{{ __('Agent') }}</dt><dd><b data-f="agent"></b>&nbsp;<span class="muted" data-f="agent_name"></span></dd>
                        <dt>{{ __('Bank') }}</dt><dd data-f="bank"></dd>
                        <dt>{{ __('Account') }}</dt><dd><b data-f="account_no"></b> <button type="button" class="btn ghost sm" data-st-copy="account_no">{{ __('Copy') }}</button></dd>
                        <dt>{{ __('Holder') }}</dt><dd><b data-f="account_name"></b></dd>
                    </dl>
                    <dl class="st-dl">
                        <dt>{{ __('Payin') }}</dt><dd data-f="payin_amount"></dd>
                        <dt>{{ __('Payout') }}</dt><dd data-f="payout_amount"></dd>
                        <dt>{{ __('Submitted') }}</dt><dd data-f="submitted_at"></dd>
                        <dt class="st-proc">{{ __('Processing') }}</dt><dd class="st-proc"><span data-f="processing_by"></span>&nbsp;<span class="muted" data-f="processing_at"></span></dd>
                        <dt class="st-done">{{ __('Processed') }}</dt><dd class="st-done"><span data-f="decided_at"></span> {{ __('by') }} <span data-f="decided_by"></span></dd>
                        <dt class="st-remark">{{ __('Remark') }}</dt><dd class="st-remark" data-f="remark"></dd>
                    </dl>
                </div>
                <div class="muted" style="font-size:12px;margin:16px 0 6px;">{{ __('Merchants') }}</div>
                <div class="table-wrap"><table class="st-items">
                    <thead><tr><th>{{ __('Merchant') }}</th><th class="right">{{ __('Payin') }}</th><th class="right">{{ __('Payout') }}</th><th class="right">{{ __('Total') }}</th></tr></thead>
                    <tbody id="st-items"></tbody>
                </table></div>
            </div>
            <div id="st-actions" class="st-actions" hidden>
                <input type="text" id="st-remark-input" maxlength="500" placeholder="{{ __('Remark (optional, shown to the agent)') }}">
                <form method="POST" id="st-reject" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Reject this settlement? The amounts go back to the merchants.')) }})">@csrf
                    <input type="hidden" name="remark"><button class="btn danger" type="submit">{{ __('Reject') }}</button></form>
                <form method="POST" id="st-approve" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Approve this settlement? Make sure the money has been sent.')) }})">@csrf
                    <input type="hidden" name="remark"><button class="btn green" type="submit">{{ __('Approve') }}</button></form>
            </div>
        </div>
    </div>
</div>
<style>
    #settlementModal [hidden] { display:none !important; }
    .st-hero { display:flex; justify-content:space-between; align-items:center; background:var(--panel2); border:1px solid var(--line);
        border-radius:12px; padding:12px 16px; margin-bottom:14px; }
    .st-amt { color:var(--muted); font-size:13px; } .st-amt b { color:var(--text); font-size:22px; font-variant-numeric:tabular-nums; }
    .st-cols { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
    @media (max-width:640px) { .st-cols { grid-template-columns:1fr; } }
    .st-dl { display:grid; grid-template-columns:90px 1fr; gap:7px 12px; margin:0; font-size:13px; }
    .st-dl dt { color:var(--muted); font-size:12px; }
    .st-dl dd { margin:0; word-break:break-all; display:flex; align-items:center; flex-wrap:wrap; gap:4px; }
    .st-items { width:100%; font-size:12.5px; }
    .st-actions { display:flex; gap:10px; align-items:center; margin-top:18px; padding-top:16px; border-top:1px solid var(--line); flex-wrap:wrap; }
    .st-actions form { margin:0; }
    .st-actions input[type=text] { flex:1; min-width:200px; }
</style>
<script>
(function () {
    var modal = document.getElementById('settlementModal');
    if (!modal) return;
    var $ = function (s) { return modal.querySelector(s); };
    var T = {{ \Illuminate\Support\Js::from(['settlement' => __('Settlement'), 'process' => __('Process settlement'), 'loading' => __('Loading…'), 'fail' => __('Could not load this settlement.'), 'copied' => __('Copied')]) }};
    var esc = function (v) { var d = document.createElement('div'); d.textContent = v == null ? '—' : v; return d.innerHTML; };
    var current = null, opened = false;

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('a[data-settlement], button[data-settlement]') : null;
        if (!btn) return;
        e.preventDefault();
        $('#st-loading').hidden = false; $('#st-loading').textContent = T.loading;
        $('#st-content').hidden = true; $('#st-actions').hidden = true; $('#st-remark-input').value = '';
        modal.classList.add('open');

        fetch(btn.dataset.settlement, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (d) {
                current = d; opened = true;
                modal.querySelectorAll('[data-f]').forEach(function (el) {
                    var v = d[el.dataset.f]; el.textContent = (v === null || v === undefined || v === '') ? '—' : v;
                });
                var st = $('#st-status'); st.className = 'tag ' + d.status; st.textContent = d.status_label;
                $('#st-title').textContent = (d.can_decide ? T.process : T.settlement) + ' #' + d.id;
                modal.querySelectorAll('.st-proc').forEach(function (el) { el.hidden = !d.processing_by; });
                modal.querySelectorAll('.st-done').forEach(function (el) { el.hidden = !d.decided_by; });
                modal.querySelectorAll('.st-remark').forEach(function (el) { el.hidden = !d.remark; });
                $('#st-items').innerHTML = d.items.map(function (i) {
                    return '<tr><td><b>' + esc(i.merchant) + '</b> <span class="muted">' + esc(i.name) + '</span></td><td class="right">' + esc(i.payin) +
                        '</td><td class="right">' + esc(i.payout) + '</td><td class="right"><b>' + esc(i.total) + '</b></td></tr>';
                }).join('');
                $('#st-approve').action = d.approve_url || ''; $('#st-reject').action = d.reject_url || '';
                $('#st-loading').hidden = true; $('#st-content').hidden = false; $('#st-actions').hidden = !d.can_decide;
            })
            .catch(function () { $('#st-loading').textContent = T.fail; });
    });

    // Remark typed once is sent with whichever button is pressed.
    ['#st-approve', '#st-reject'].forEach(function (id) {
        $(id).addEventListener('submit', function () { this.querySelector('[name=remark]').value = $('#st-remark-input').value; });
    });

    $('[data-st-copy]').addEventListener('click', function () {
        var b = this; if (!current) return;
        navigator.clipboard.writeText(String(current[b.dataset.stCopy] || '')).then(function () {
            var t = b.textContent; b.textContent = T.copied; setTimeout(function () { b.textContent = t; }, 1200);
        });
    });

    // Opening a pending settlement turns it into "processing": refresh the list when the popup closes.
    modal.addEventListener('click', function (e) {
        if (opened && (e.target === modal || (e.target.closest && e.target.closest('[data-modal-close]')))) { opened = false; location.reload(); }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && opened) { opened = false; location.reload(); } });
})();
</script>
