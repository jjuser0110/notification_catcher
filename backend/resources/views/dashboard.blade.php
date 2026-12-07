@extends('layouts.sidebar')
@section('title', 'Dashboard')

@section('content')
<div class="hero">
    <div class="hero-eye">/// PAYMENTS IN MOTION</div>
    <div class="hero-flex">
        <div>
            <div class="hero-label">Payins approved today</div>
            <div class="hero-value"><span class="cur">MYR</span>{{ number_format($stats['payin_today'], 2) }}</div>
            <div class="hero-sub">{{ $stats['pending_payins'] }} pending · available balance MYR {{ number_format($stats['all_wallet'], 2) }}</div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <div class="hero-chip">
                <div class="k">Payin</div>
                <div class="v" style="font-size:15px;">{{ $settings->payin_enabled && ($me->isStaffSide() || $me->serviceEnabled('payin')) ? '● Live' : '○ Off' }}</div>
            </div>
            <div class="hero-chip">
                <div class="k">Payout</div>
                <div class="v" style="font-size:15px;">{{ $settings->payout_enabled && ($me->isStaffSide() || $me->serviceEnabled('payout')) ? '● Live' : '○ Off' }}</div>
            </div>
            <div class="hero-chip">
                <div class="k">Pending settlements</div>
                <div class="v">{{ $stats['pending_settlements'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="cards">
    <div class="card">
        <div class="ico">{!! hpayIcon('payin') !!}</div>
        <div class="label">Payin wallet</div>
        <div class="value">{{ number_format($stats['payin_wallet'], 2) }}</div>
        <div class="sub">MYR available to pay in</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('settle') !!}</div>
        <div class="label">Payout wallet</div>
        <div class="value">{{ number_format($stats['payout_wallet'], 2) }}</div>
        <div class="sub">MYR available to pay out</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('bank') !!}</div>
        <div class="label">All wallet</div>
        <div class="value">{{ number_format($stats['all_wallet'], 2) }}</div>
        <div class="sub">MYR total balance</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('sliders') !!}</div>
        <div class="label">Quota</div>
        <div class="value">{{ number_format($stats['quota'], 2) }}</div>
        <div class="sub">MYR assigned quota</div>
    </div>
</div>

<div class="cards">
    @if(! $me->isMerchant())
        <div class="card">
            <div class="ico">{!! hpayIcon('store') !!}</div>
            <div class="label">Merchants</div>
            <div class="value">{{ $stats['merchants'] }}</div>
            <div class="sub">under your account</div>
        </div>
    @endif
    @if($me->isStaffSide() || $me->isCustomer())
        <div class="card">
            <div class="ico">{!! hpayIcon('users') !!}</div>
            <div class="label">Customers</div>
            <div class="value">{{ $stats['customers'] }}</div>
            <div class="sub">agents in your tree</div>
        </div>
    @endif
    <div class="card">
        <div class="ico">{!! hpayIcon('payin') !!}</div>
        <div class="label">Payin today</div>
        <div class="value">{{ number_format($stats['payin_today'], 2) }}</div>
        <div class="sub">MYR approved today</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('message') !!}</div>
        <div class="label">Pending payins</div>
        <div class="value">{{ $stats['pending_payins'] }}</div>
        <div class="sub">awaiting approval</div>
    </div>
    <div class="card">
        <div class="ico">{!! hpayIcon('settle') !!}</div>
        <div class="label">Pending settlements</div>
        <div class="value" style="color:var(--accent)">{{ $stats['pending_settlements'] }}</div>
        <div class="sub">batches to process</div>
    </div>
</div>

<div class="dash-grid">
    <div class="panel flush">
        <div class="panel-head"><h2>Recent payins</h2><a href="{{ route('payins.index') }}" class="btn ghost sm">View all</a></div>
        @if($recentPayins->isEmpty())
            <div class="muted" style="padding:22px 16px;text-align:center;">No payins yet.</div>
        @else
        <div class="table-wrap bare"><table>
            <thead><tr><th>Txn No</th><th>Merchant</th><th class="right">Amount</th><th>Status</th><th>Time</th></tr></thead>
            <tbody>
            @foreach($recentPayins as $p)
                <tr>
                    <td><a href="{{ route('payins.show', $p) }}">{{ $p->transaction_no }}</a></td>
                    <td>{{ $p->merchant?->username }}</td>
                    <td class="right num">{{ number_format($p->amount, 2) }}</td>
                    <td><span class="tag {{ $p->status }}">{{ ucfirst($p->status) }}</span></td>
                    <td class="muted">{{ $p->created_at->format('m-d H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        @endif
    </div>
    <div class="panel flush">
        <div class="panel-head"><h2>Recent payouts</h2><a href="{{ route('payouts.index') }}" class="btn ghost sm">View all</a></div>
        @if($recentPayouts->isEmpty())
            <div class="muted" style="padding:22px 16px;text-align:center;">No payouts yet.</div>
        @else
        <div class="table-wrap bare"><table>
            <thead><tr><th>Txn No</th><th>Account</th><th class="right">Amount</th><th>Status</th><th>Time</th></tr></thead>
            <tbody>
            @foreach($recentPayouts as $p)
                <tr>
                    <td><strong>{{ $p->transaction_no }}</strong></td>
                    <td>{{ $p->bank_account }}</td>
                    <td class="right num">{{ number_format($p->amount, 2) }}</td>
                    <td><span class="tag {{ $p->status }}">{{ ucfirst($p->status) }}</span></td>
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
    <h2>Your API credentials</h2>
    <p class="muted">Send the API token as <code class="k">Authorization: Bearer {api_token}</code>. The API key is never sent — it only goes into signature = sha256(username + api_key + reference_no + amount).</p>
    <div class="field"><label>Username</label><code class="k">{{ $me->username }}</code></div>
    <div class="field"><label>API token</label><code class="k">{{ $me->api_token }}</code></div>
    <div class="field"><label>API key</label><code class="k">{{ $me->api_key }}</code></div>
</div>
@endif
@endsection