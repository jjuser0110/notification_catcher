@extends('layouts.sidebar')
@section('title', 'Quota')

@section('content')
<div class="page-head"><h1>Quota</h1>
    <button type="button" class="btn" data-modal-open="quotaModal">+ Add quota</button>
</div>

<div class="cards">
    <div class="card">
        <div class="ico">{!! hpayIcon('sliders') !!}</div>
        <div class="label">Your available quota</div>
        <div class="value">{{ $isUnlimited ? '∞' : number_format($me->quota, 2) }}</div>
        <div class="sub">{{ $isUnlimited ? 'Superadmin can grant any amount' : 'MYR you can grant to your users' }}</div>
    </div>
</div>

<div class="modal-overlay {{ $errors->any() ? 'open' : '' }}" id="quotaModal">
    <div class="modal">
        <div class="modal-head"><h2>Add quota</h2><button type="button" class="modal-close" data-modal-close>&times;</button></div>
        <div class="modal-body">
            @if($recipients->isEmpty())
                <p class="muted">You have no customers or merchants to grant quota to yet.</p>
            @else
                <form method="POST" action="{{ route('quota.store') }}">
                    @csrf
                    <div class="field"><label>Grant to</label>
                        <select name="to_user_id" required>
                            @foreach($recipients as $r)
                                <option value="{{ $r->id }}" @selected(old('to_user_id') == $r->id)>
                                    {{ $r->name }} ({{ $r->username }}) — {{ ucfirst($r->role) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field"><label>Amount{{ $isUnlimited ? '' : ' (max '.number_format($me->quota, 2).')' }}</label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required>
                    </div>
                    <button class="btn" type="submit">Add quota</button>
                </form>
            @endif
        </div>
    </div>
</div>

@if($logs->isEmpty())
    <div class="panel muted" style="text-align:center;">No quota granted yet.</div>
@else
<table>
    <thead><tr><th>When</th><th>From</th><th>To</th><th class="right">Amount</th><th class="right">Balance after</th><th>By</th></tr></thead>
    <tbody>
        @foreach($logs as $log)
        <tr>
            <td data-label="When" class="muted">{{ $log->created_at->format('Y-m-d H:i') }}</td>
            <td data-label="From">{{ $log->fromUser?->username ?? 'Superadmin' }}</td>
            <td data-label="To"><strong>{{ $log->toUser?->username ?? '—' }}</strong>
                <div class="muted">{{ $log->toUser ? ucfirst($log->toUser->role) : '' }}</div></td>
            <td data-label="Amount" class="right">{{ number_format($log->amount, 2) }}</td>
            <td data-label="Balance after" class="right">{{ $log->to_balance_after !== null ? number_format($log->to_balance_after, 2) : '—' }}</td>
            <td data-label="By" class="muted">{{ $log->creator?->username ?? '—' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>
<div>{{ $logs->links() }}</div>
@endif
@endsection
