@extends('layouts.sidebar')
@section('title', 'Edit '.$user->username)

@section('content')
<div class="page-head"><h1>Edit {{ $user->username }}</h1>
    <a href="{{ route('users.index', $user->role) }}" class="btn ghost">Back</a></div>

<form method="POST" action="{{ route('users.update', $user) }}" class="form-card">
    @csrf @method('PUT')
    <div class="fc-head"><h2>{{ ucfirst($user->role) }} details</h2></div>
    <div class="fc-body">
        <div class="form-section">Account</div>
        <div class="form-grid">
            <div class="field"><label>Username</label>
                <input type="text" value="{{ $user->username }}" disabled></div>
            <div class="field"><label>Name</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div class="field"><label>Quota</label>
                <input type="text" value="{{ number_format($user->quota, 2) }}" disabled>
                <div class="hint">Managed on the Quota page</div></div>
        </div>

        @if($hasRate)
            <div class="form-section">Rates</div>
            @if($user->role === 'merchant')
                <div class="form-grid">
                    <div class="field"><label>Payin rate %</label><input type="text" value="{{ number_format($user->payin_rate, 2) }}" disabled></div>
                    <div class="field"><label>Payout rate %</label><input type="text" value="{{ number_format($user->payout_rate, 2) }}" disabled></div>
                </div>
                <p class="hint" style="margin:-6px 0 14px;">Follows customer “{{ $user->parent?->username }}”.</p>
            @else
                <div class="form-grid">
                    <div class="field"><label>Payin rate %</label>
                        <input type="number" step="0.01" name="payin_rate" value="{{ old('payin_rate', $user->payin_rate) }}"
                               min="{{ $payinMin }}" max="{{ $payinMax }}" required>
                        <div class="hint">Allowed {{ $payinMin }} – {{ $payinMax }}. Its merchants follow this rate.</div></div>
                    <div class="field"><label>Payout rate %</label>
                        <input type="number" step="0.01" name="payout_rate" value="{{ old('payout_rate', $user->payout_rate) }}"
                               min="{{ $payoutMin }}" max="{{ $payoutMax }}" required>
                        <div class="hint">Allowed {{ $payoutMin }} – {{ $payoutMax }}</div></div>
                </div>
            @endif

            <div class="form-section">Services</div>
            <div class="switches">
                <label class="switch"><input type="checkbox" name="payin_enabled" value="1" @checked(old('payin_enabled', $user->payin_enabled))>
                    <span>Payin<small>Allow deposits</small></span></label>
                <label class="switch"><input type="checkbox" name="payout_enabled" value="1" @checked(old('payout_enabled', $user->payout_enabled))>
                    <span>Payout<small>Allow withdrawals</small></span></label>
            </div>
        @endif
    </div>
    <div class="fc-foot"><button class="btn" type="submit">Save changes</button></div>
</form>

<form method="POST" action="{{ route('users.reset', $user) }}" class="form-card">
    @csrf
    <div class="fc-head"><h2>Reset password</h2></div>
    <div class="fc-body">
        <div class="field" style="max-width:360px;"><label>New password</label>
            <input type="text" name="password" placeholder="Min 6 characters" required autocomplete="off"></div>
    </div>
    <div class="fc-foot"><button class="btn" type="submit">Reset password</button></div>
</form>

@if($user->role === 'merchant')
<div class="form-card">
    <div class="fc-head"><h2>API credentials</h2>
        <p>Send the API token as <code class="k">Authorization: Bearer {api_token}</code>. The API key is never sent — it only goes into signature = sha256(username + api_key + reference_no + amount).</p></div>
    <div class="fc-body">
        <div class="field"><label>Username</label><code class="k">{{ $user->username }}</code></div>
        <div class="field"><label>API token</label><code class="k">{{ $user->api_token }}</code></div>
        <div class="field"><label>API key</label><code class="k">{{ $user->api_key }}</code></div>
    </div>
</div>
@endif
@endsection
