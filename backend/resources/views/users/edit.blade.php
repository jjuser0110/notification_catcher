@extends('layouts.sidebar')
@section('title', 'Edit '.$user->username)

@section('content')
<div class="page-head"><h1>Edit {{ $user->username }}</h1>
    <a href="{{ route('users.index', $user->role) }}" class="btn ghost">{{ __('Back') }}</a></div>

<form method="POST" action="{{ route('users.update', $user) }}" class="form-card">
    @csrf @method('PUT')
    <div class="fc-head"><h2>{{ __(ucfirst($user->role)) }} details</h2></div>
    <div class="fc-body">
        <div class="form-section">{{ __('Account') }}</div>
        <div class="form-grid">
            <div class="field"><label>{{ __('Username') }}</label>
                <input type="text" value="{{ $user->username }}" disabled></div>
            <div class="field"><label>{{ __('Name') }}</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div class="field"><label>{{ __('Quota') }}</label>
                <input type="text" value="{{ number_format($user->quota, 2) }}" disabled>
                <div class="hint">{{ __('Managed on the Quota page') }}</div></div>
        </div>

        @if($hasRate)
            <div class="form-section">{{ __('Rates') }}</div>
            @if($user->role === 'merchant')
                <div class="form-grid">
                    <div class="field"><label>{{ __('Payin rate %') }}</label><input type="text" value="{{ number_format($user->payin_rate, 2) }}" disabled></div>
                    <div class="field"><label>{{ __('Payout rate %') }}</label><input type="text" value="{{ number_format($user->payout_rate, 2) }}" disabled></div>
                </div>
                <p class="hint" style="margin:-6px 0 14px;">Follows customer “{{ $user->parent?->username }}”.</p>
            @else
                <div class="form-grid">
                    <div class="field"><label>{{ __('Payin rate %') }}</label>
                        <input type="number" step="0.01" name="payin_rate" value="{{ old('payin_rate', $user->payin_rate) }}"
                               min="{{ $payinMin }}" max="{{ $payinMax }}" required>
                        <div class="hint">Allowed {{ $payinMin }} – {{ $payinMax }}. Its merchants follow this rate.</div></div>
                    <div class="field"><label>{{ __('Payout rate %') }}</label>
                        <input type="number" step="0.01" name="payout_rate" value="{{ old('payout_rate', $user->payout_rate) }}"
                               min="{{ $payoutMin }}" max="{{ $payoutMax }}" required>
                        <div class="hint">Allowed {{ $payoutMin }} – {{ $payoutMax }}</div></div>
                </div>
            @endif

            <div class="form-section">{{ __('Services') }}</div>
            <div class="switches">
                <label class="switch"><input type="checkbox" name="payin_enabled" value="1" @checked(old('payin_enabled', $user->payin_enabled))>
                    <span>{{ __('Payin') }}<small>{{ __('Allow deposits') }}</small></span></label>
                <label class="switch"><input type="checkbox" name="payout_enabled" value="1" @checked(old('payout_enabled', $user->payout_enabled))>
                    <span>{{ __('Payout') }}<small>{{ __('Allow withdrawals') }}</small></span></label>
            </div>
        @endif
    </div>
    <div class="fc-foot"><button class="btn" type="submit">{{ __('Save changes') }}</button></div>
</form>

<form method="POST" action="{{ route('users.reset', $user) }}" class="form-card">
    @csrf
    <div class="fc-head"><h2>{{ __('Reset password') }}</h2></div>
    <div class="fc-body">
        <div class="field" style="max-width:360px;"><label>{{ __('New password') }}</label>
            <input type="text" name="password" placeholder="{{ __('Min 6 characters') }}" required autocomplete="off"></div>
    </div>
    <div class="fc-foot"><button class="btn" type="submit">{{ __('Reset password') }}</button></div>
</form>

@if($user->role === 'merchant')
<div class="form-card">
    <div class="fc-head"><h2>{{ __('API credentials') }}</h2>
        <p>Send the API token as <code class="k">Authorization: Bearer {api_token}</code>. The API key is never sent — it only goes into signature = sha256(username + api_key + reference_no + amount).</p></div>
    <div class="fc-body">
        <div class="field"><label>{{ __('Username') }}</label><code class="k">{{ $user->username }}</code></div>
        <div class="field"><label>{{ __('API token') }}</label><code class="k">{{ $user->api_token }}</code></div>
        <div class="field"><label>{{ __('API key') }}</label><code class="k">{{ $user->api_key }}</code></div>
    </div>
</div>
@endif
@endsection
