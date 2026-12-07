@extends('layouts.sidebar')
@section('title', 'New '.$roleLabel)

@section('content')
<div class="page-head"><h1>New {{ $roleLabel }}</h1>
    <a href="{{ route('users.index', $role) }}" class="btn ghost">Back</a></div>

<form method="POST" action="{{ route('users.store', $role) }}" class="form-card">
    @csrf
    <div class="fc-head">
        <h2>{{ $roleLabel }} details</h2>
        <p>Login details for the new {{ strtolower($roleLabel) }}.</p>
    </div>
    <div class="fc-body">
        <div class="form-section">Account</div>
        <div class="form-grid">
            <div class="field"><label>Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="off"></div>
            <div class="field"><label>Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required></div>
            <div class="field"><label>Password</label>
                <input type="text" name="password" value="{{ old('password') }}" required placeholder="Min 6 characters" autocomplete="off"></div>
        </div>

        @if($hasRate)
            <div class="form-section">Rates</div>
            @if($role === 'merchant')
                <div class="form-grid">
                    <div class="field"><label>Payin rate %</label><input type="text" value="{{ number_format($payinDefault, 2) }}" disabled></div>
                    <div class="field"><label>Payout rate %</label><input type="text" value="{{ number_format($payoutDefault, 2) }}" disabled></div>
                </div>
                <p class="hint" style="margin:-6px 0 14px;">A merchant follows your customer rate. API key is generated automatically.</p>
            @else
                <div class="form-grid">
                    <div class="field"><label>Payin rate %</label>
                        <input type="number" step="0.01" name="payin_rate" value="{{ old('payin_rate', $payinDefault) }}"
                               min="{{ $payinMin }}" max="{{ $payinMax }}" required>
                        <div class="hint">Allowed {{ $payinMin }} – {{ $payinMax }}</div></div>
                    <div class="field"><label>Payout rate %</label>
                        <input type="number" step="0.01" name="payout_rate" value="{{ old('payout_rate', $payoutDefault) }}"
                               min="{{ $payoutMin }}" max="{{ $payoutMax }}" required>
                        <div class="hint">Allowed {{ $payoutMin }} – {{ $payoutMax }}</div></div>
                </div>
            @endif

            <div class="form-section">Services</div>
            <div class="switches">
                <label class="switch"><input type="checkbox" name="payin_enabled" value="1" @checked(old('payin_enabled', ! $errors->any() ? '1' : null))>
                    <span>Payin<small>Allow deposits</small></span></label>
                <label class="switch"><input type="checkbox" name="payout_enabled" value="1" @checked(old('payout_enabled', ! $errors->any() ? '1' : null))>
                    <span>Payout<small>Allow withdrawals</small></span></label>
            </div>
        @endif
    </div>
    <div class="fc-foot">
        <a href="{{ route('users.index', $role) }}" class="btn ghost">Cancel</a>
        <button class="btn" type="submit">Create {{ $roleLabel }}</button>
    </div>
</form>
@endsection
