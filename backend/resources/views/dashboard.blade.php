@extends('layouts.sidebar')
@section('title', __('Dashboard'))

@section('content')
<div class="hero">
    <div class="hero-eye">{{ __('/// PAYMENTS IN MOTION') }}</div>
    <div class="hero-flex">
        <div>
            <div class="hero-label">{{ __('Payins approved today') }}</div>
            <div class="hero-value"><span class="cur">MYR</span>{{ number_format($stats['payin_today'], 2) }}</div>
            <div class="hero-sub">{{ __(':count pending · available balance MYR :amount', ['count' => $stats['pending_payins'], 'amount' => number_format($stats['all_wallet'], 2)]) }}</div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <div class="hero-chip">
                <div class="k">{{ __('Payin') }}</div>
                <div class="v" style="font-size:15px;">{{ $settings->payin_enabled && ($me->isStaffSide() || $me->serviceEnabled('payin')) ? '● '.__('Live') : '○ '.__('Off') }}</div>
            </div>
            <div class="hero-chip">
                <div class="k">{{ __('Payout') }}</div>
                <div class="v" style="font-size:15px;">{{ $settings->payout_enabled && ($me->isStaffSide() || $me->serviceEnabled('payout')) ? '● '.__('Live') : '○ '.__('Off') }}</div>
            </div>
            <div class="hero-chip">
                <div class="k">{{ __('Pending settlements') }}</div>
                <div class="v">{{ $stats['pending_settlements'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="cards">
    <div class="card">
        <div class="ico">{!! hpayIcon('payin') !!}</div>
        <div class="label">{{ __('Payin wallet') }}</div>
        <div class="value">{{ number_format($stats['payin_wallet'], 2) }}</div>
        <div class="sub">{{ __('MYR available to pay in') }}</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('settle') !!}</div>
        <div class="label">{{ __('Payout wallet') }}</div>
        <div class="value">{{ number_format($stats['payout_wallet'], 2) }}</div>
        <div class="sub">{{ __('MYR available to pay out') }}</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('bank') !!}</div>
        <div class="label">{{ __('All wallet') }}</div>
        <div class="value">{{ number_format($stats['all_wallet'], 2) }}</div>
        <div class="sub">{{ __('MYR total balance') }}</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('sliders') !!}</div>
        <div class="label">{{ __('Quota') }}</div>
        <div class="value">{{ number_format($stats['quota'], 2) }}</div>
        <div class="sub">{{ __('MYR assigned quota') }}</div>
    </div>
</div>

<div class="cards">
    @if(! $me->isMerchant())
        <div class="card">
            <div class="ico">{!! hpayIcon('store') !!}</div>
            <div class="label">{{ __('Merchants') }}</div>
            <div class="value">{{ $stats['merchants'] }}</div>
            <div class="sub">{{ __('under your account') }}</div>
        </div>
    @endif
    @if($me->isStaffSide() || $me->isCustomer())
        <div class="card">
            <div class="ico">{!! hpayIcon('users') !!}</div>
            <div class="label">{{ __('Customers') }}</div>
            <div class="value">{{ $stats['customers'] }}</div>
            <div class="sub">{{ __('agents in your tree') }}</div>
        </div>
    @endif
    <div class="card">
        <div class="ico">{!! hpayIcon('payin') !!}</div>
        <div class="label">{{ __('Payin today') }}</div>
        <div class="value">{{ number_format($stats['payin_today'], 2) }}</div>
        <div class="sub">{{ __('MYR approved today') }}</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('message') !!}</div>
        <div class="label">{{ __('Pending payins') }}</div>
        <div class="value">{{ $stats['pending_payins'] }}</div>
        <div class="sub">{{ __('awaiting approval') }}</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('settle') !!}</div>
        <div class="label">{{ __('Pending settlements') }}</div>
        <div class="value" style="color:var(--accent)">{{ $stats['pending_settlements'] }}</div>
        <div class="sub">{{ __('batches to process') }}</div>
    </div>
</div>

<div class="dash-grid">
    <div class="panel flush">
        <div class="panel-head"><h2>{{ __('Recent payins') }}</h2><a href="{{ route('payins.index') }}" class="btn ghost sm">{{ __('View all') }}</a></div>
        @if($recentPayins->isEmpty())
            <div class="muted" style="padding:22px 16px;text-align:center;">{{ __('No payins yet.') }}</div>
        @else
        <div class="table-wrap bare"><table>
            <thead><tr><th>{{ __('Txn No') }}</th><th>{{ __('Merchant') }}</th><th class="right">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Time') }}</th></tr></thead>
            <tbody>
            @foreach($recentPayins as $p)
                <tr>
                    <td><a href="#" data-payin="{{ route('payins.details', $p) }}">{{ $p->transaction_no }}</a></td>
                    <td>{{ $p->merchant?->username }}</td>
                    <td class="right num">{{ number_format($p->amount, 2) }}</td>
                    <td><span class="tag {{ $p->status }}">{{ __(ucfirst($p->status)) }}</span></td>
                    <td class="muted">{{ $p->created_at->format('m-d H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @endif
    </div>
    <div class="panel flush">
        <div class="panel-head"><h2>{{ __('Recent payouts') }}</h2><a href="{{ route('payouts.index') }}" class="btn ghost sm">{{ __('View all') }}</a></div>
        @if($recentPayouts->isEmpty())
            <div class="muted" style="padding:22px 16px;text-align:center;">{{ __('No payouts yet.') }}</div>
        @else
        <div class="table-wrap bare"><table>
            <thead><tr><th>{{ __('Txn No') }}</th><th>{{ __('Account') }}</th><th class="right">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Time') }}</th></tr></thead>
            <tbody>
            @foreach($recentPayouts as $p)
                <tr>
                    <td><a href="#" data-payout="{{ route('payouts.details', $p) }}"><strong>{{ $p->transaction_no }}</strong></a></td>
                    <td>{{ $p->bank_account }}</td>
                    <td class="right num">{{ number_format($p->amount, 2) }}</td>
                    <td><span class="tag {{ $p->status }}">{{ __(ucfirst($p->status)) }}</span></td>
                    <td class="muted">{{ $p->created_at->format('m-d H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @endif
    </div>
</div>

@if($me->isMerchant())
<div class="panel">
    <h2>{{ __('Your API credentials') }}</h2>
    <p class="muted">Send the API token as <code class="k">Authorization: Bearer {api_token}</code>. The API key is never sent — it only goes into signature = sha256(username + api_key + reference_no + amount).</p>
    <div class="field"><label>{{ __('Username') }}</label><code class="k">{{ $me->username }}</code></div>
    <div class="field"><label>{{ __('API token') }}</label><code class="k">{{ $me->api_token }}</code></div>
    <div class="field"><label>{{ __('API key') }}</label><code class="k">{{ $me->api_key }}</code></div>
</div>
@endif
@endsection