@extends('layouts.sidebar')
@section('title', $title)

@section('content')
<div class="page-head">
    <h1>{{ $title }}</h1>
    <form method="GET" class="inline-form">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Search username / name') }}" style="width:220px;display:inline-block;">
    </form>
    @if($canCreate)
        <a href="{{ route('users.create', $role) }}" class="btn">+ New {{ __(ucfirst($role)) }}</a>
    @endif
</div>

@if($users->isEmpty())
    <div class="empty">No {{ $role }}s yet.</div>
@else
<div class="table-wrap"><table>
    <thead>
        <tr>
            <th>{{ __('Username') }}</th><th>{{ __('Name') }}</th><th>{{ __('Parent') }}</th>
            @if($hasRate)<th class="right">{{ __('Payin %') }}</th><th class="right">{{ __('Payout %') }}</th>@endif
            <th class="right">{{ __('Payin wallet') }}</th><th class="right">{{ __('Payout wallet') }}</th>
            @if($hasRate)<th>{{ __('Payin') }}</th><th>{{ __('Payout') }}</th>@endif
            <th>{{ __('Status') }}</th><th>{{ __('Last login') }}</th><th class="right">{{ __('Actions') }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach($users as $user)
        <tr>
            <td data-label="Username"><strong>{{ $user->username }}</strong></td>
            <td data-label="Name">{{ $user->name }}</td>
            <td data-label="Parent" class="muted">{{ $user->parent?->username ?? '—' }}</td>
            @if($hasRate)
                <td data-label="Payin %" class="right">{{ $user->payin_rate !== null ? number_format($user->payin_rate,2) : '—' }}</td>
                <td data-label="Payout %" class="right">{{ $user->payout_rate !== null ? number_format($user->payout_rate,2) : '—' }}</td>
            @endif
            <td data-label="Payin wallet" class="right">{{ number_format($user->payin_wallet,2) }}</td>
            <td data-label="Payout wallet" class="right">{{ number_format($user->payout_wallet,2) }}</td>
            @if($hasRate)
                <td><span class="tag {{ $user->payin_enabled ? 'on' : 'off' }}">{{ __($user->payin_enabled ? 'On' : 'Off') }}</span></td>
                <td><span class="tag {{ $user->payout_enabled ? 'on' : 'off' }}">{{ __($user->payout_enabled ? 'On' : 'Off') }}</span></td>
            @endif
            <td data-label="Status"><span class="tag {{ $user->is_active ? 'on' : 'off' }}">{{ __($user->is_active ? 'Active' : 'Disabled') }}</span></td>
            <td data-label="Last login" class="muted">{{ $user->last_login_at?->diffForHumans() ?? 'never' }}</td>
            <td class="right actions" style="white-space:nowrap;">
                @if($role === 'merchant')
                    <button type="button" class="btn ghost sm" data-credentials="{{ route('users.credentials', $user) }}">{{ __('API keys') }}</button>
                @endif
                <a href="{{ route('users.edit', $user) }}" class="btn ghost sm">{{ __('Edit') }}</a>
                <form method="POST" action="{{ route('users.toggle', $user) }}" class="inline-form">@csrf
                    <button class="btn sm {{ $user->is_active ? 'danger' : 'green' }}">{{ __($user->is_active ? 'Disable' : 'Enable') }}</button>
                </form>
            </td>
        </tr>
        @endforeach
    </tbody>
</table></div>
<div>{{ $users->links() }}</div>
@endif

@if($role === 'merchant')
<div class="modal-overlay" id="credModal">
    <div class="modal">
        <div class="modal-head"><h2>{{ __('API credentials') }}</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            <p class="hint" style="margin:0 0 14px;">Send the API token as <code class="k">Authorization: Bearer {api_token}</code>. The API key is never sent — it only goes into signature = sha256(username + api_key + reference_no + amount).</p>
            @foreach(['username' => 'Username', 'api_token' => 'API token', 'api_key' => 'API key'] as $k => $label)
            <div class="field"><label>{{ $label }}</label>
                <div class="cred-row"><code class="k" data-cred="{{ $k }}">…</code>
                    <button type="button" class="btn ghost sm" data-copy="{{ $k }}">{{ __('Copy') }}</button></div>
            </div>
            @endforeach
        </div>
    </div>
</div>
<style>
    .cred-row { display:flex; align-items:center; gap:8px; }
    .cred-row code { flex:1; padding:8px 10px; min-height:34px; display:flex; align-items:center; }
</style>
<script>
(function () {
    var modal = document.getElementById('credModal');
    document.querySelectorAll('[data-credentials]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            modal.querySelectorAll('[data-cred]').forEach(function (el) { el.textContent = 'Loading…'; });
            modal.classList.add('open');
            fetch(btn.dataset.credentials, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw r; return r.json(); })
                .then(function (d) {
                    modal.querySelectorAll('[data-cred]').forEach(function (el) { el.textContent = d[el.dataset.cred] || '—'; });
                })
                .catch(function () {
                    modal.querySelectorAll('[data-cred]').forEach(function (el) { el.textContent = 'Could not load'; });
                });
        });
    });
    modal.querySelectorAll('[data-copy]').forEach(function (b) {
        b.addEventListener('click', function () {
            var text = modal.querySelector('[data-cred="' + b.dataset.copy + '"]').textContent;
            navigator.clipboard.writeText(text).then(function () {
                b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1200);
            });
        });
    });
    // Wipe values when closed so they don't linger in the page.
    modal.addEventListener('click', function (e) {
        if (e.target === modal || e.target.closest('[data-modal-close]')) {
            modal.querySelectorAll('[data-cred]').forEach(function (el) { el.textContent = '…'; });
        }
    });
})();
</script>
@endif
@endsection
