@extends('layouts.app')
@section('title', __('Log in'))

@section('content')
<style>
    main { padding:0 !important; max-width:none !important; }
    .login-screen { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px;
        position:relative; overflow:hidden; }
    .login-screen::before { content:""; position:absolute; width:620px; height:620px; border-radius:50%;
        top:-220px; right:-160px; background:radial-gradient(circle, rgba(228,0,43,.30), transparent 62%); filter:blur(8px); }
    .login-screen::after { content:""; position:absolute; width:520px; height:520px; border-radius:50%;
        bottom:-220px; left:-160px; background:radial-gradient(circle, rgba(228,0,43,.18), transparent 62%); }
    .login-card { position:relative; z-index:1; width:100%; max-width:390px; background:var(--panel);
        border:1px solid var(--line); border-radius:22px; box-shadow:0 30px 70px rgba(0,0,0,.45); overflow:hidden; }
    .login-top { padding:30px 32px 22px; text-align:center;
        background:linear-gradient(135deg, rgba(228,0,43,.14), rgba(228,0,43,.02)); border-bottom:1px solid var(--line); }
    .login-top .logo { line-height:0; }
    .login-top .logo img { height:72px; width:auto; max-width:100%; }
    .login-top .logo .on-light, :root[data-theme="light"] .login-top .logo .on-dark { display:none; }
    :root[data-theme="light"] .login-top .logo .on-light { display:inline-block; }
    .login-top .tag { font-size:10px; letter-spacing:.26em; font-weight:800; color:var(--muted); margin-top:7px; }
    .login-body { padding:26px 32px 30px; }
    .login-body h2 { margin:0 0 4px; font-size:18px; }
    .login-body .hint { color:var(--muted); font-size:13px; margin:0 0 22px; }
    .login-field { margin-bottom:16px; }
    .login-field label { display:block; margin-bottom:7px; color:var(--muted); font-size:12.5px; font-weight:600; }
    .login-field input[type=text], .login-field input[type=password] { width:100%; padding:12px 13px;
        background:var(--panel2); border:1px solid var(--line); border-radius:11px; color:var(--text); font-size:14px;
        transition:border-color .15s, box-shadow .15s; }
    .login-field input:focus { outline:none; border-color:var(--accent); box-shadow:0 0 0 3px rgba(228,0,43,.15); }
    .login-remember { display:flex; align-items:center; gap:9px; margin:4px 0 22px; color:var(--muted); font-size:13px; }
    .login-remember input { width:16px; height:16px; accent-color:var(--accent); }
    .login-btn { width:100%; padding:13px; border:none; border-radius:12px; cursor:pointer; font-size:14.5px;
        font-weight:800; color:#fff; letter-spacing:.2px; background:linear-gradient(135deg,#ff3b57,#d20a2d);
        box-shadow:0 12px 26px rgba(228,0,43,.35); transition:filter .15s, transform .05s; }
    .login-btn:hover { filter:brightness(1.06); }
    .login-btn:active { transform:translateY(1px); }
    .login-err { background:rgba(248,113,113,.12); color:var(--red, #f87171); border:1px solid rgba(248,113,113,.3);
        padding:11px 13px; border-radius:11px; margin-bottom:18px; font-size:13px; }
    .login-lang { position:absolute; top:20px; right:20px; z-index:2; margin:0; }
    .login-lang select { padding:8px 12px; border:1px solid var(--line); border-radius:10px; background:var(--panel);
        color:var(--text); font:inherit; font-size:13px; font-weight:600; cursor:pointer; }
    .portal-pill { display:inline-block; margin-top:10px; padding:4px 12px; border-radius:999px; font-size:11.5px; font-weight:700;
        color:var(--accent); background:rgba(228,0,43,.12); border:1px solid rgba(228,0,43,.3); }
    .login-foot { text-align:center; color:var(--muted); font-size:11.5px; margin-top:18px; letter-spacing:.02em; }
</style>

<div class="login-screen">
    <form method="POST" action="{{ route('locale') }}" class="login-lang">@csrf
        <select name="locale" aria-label="{{ __('Language') }}" onchange="this.form.submit()">
            @foreach(\App\Http\Middleware\SetLocale::LOCALES as $code => $label)
                <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
    <div class="login-card">
        <div class="login-top">
            <div class="logo">
                <img class="on-dark" src="{{ asset('images/hpay-logo-dark.webp') }}" alt="HPay" width="216" height="72">
                <img class="on-light" src="{{ asset('images/hpay-logo-light.webp') }}" alt="HPay" width="216" height="72">
            </div>
            <div class="tag">{{ __('PAYMENT GATEWAY') }}</div>
            @php($portal = \App\Support\Portal::current())
            @if($portal === 'staff')<div class="portal-pill">{{ __('Staff portal') }}</div>
            @elseif($portal === 'agent')<div class="portal-pill">{{ __('Agent & merchant portal') }}</div>@endif
        </div>
        <div class="login-body">
            <h2>{{ __('Welcome back') }}</h2>
            <p class="hint">{{ __('Sign in to your workspace to continue.') }}</p>

            <form method="POST" action="{{ url('/login') }}">
                @csrf
                @error('username')
                    <div class="login-err">{{ $message }}</div>
                @enderror

                <div class="login-field">
                    <label>{{ __('Username') }}</label>
                    <input type="text" name="username" value="{{ old('username') }}" autofocus required autocomplete="username">
                </div>
                <div class="login-field">
                    <label>{{ __('Password') }}</label>
                    <input type="password" name="password" required autocomplete="current-password">
                </div>

                <label class="login-remember">
                    <input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}
                </label>

                <button class="login-btn" type="submit">{{ __('Sign in') }}</button>
            </form>

            <div class="login-foot">{{ __('HPay admin workspace · secure sign-in') }}</div>
        </div>
    </div>
</div>
@endsection
