@extends('layouts.sidebar')
@section('title', __('Settlements'))

@section('content')
<div class="page-head"><h1>{{ __('Settlements') }}</h1>
    <form method="GET" class="inline-form">
        <select name="status" onchange="this.form.submit()" style="width:auto;display:inline-block;">
            <option value="">{{ __('All status') }}</option>
            @foreach(['pending','processing','approved','rejected'] as $s)
                <option value="{{ $s }}" @selected($status===$s)>{{ __(ucfirst($s)) }}</option>
            @endforeach
        </select>
        @if($filterUsers->isNotEmpty())
        <select name="user_id" onchange="this.form.submit()" style="width:auto;max-width:220px;display:inline-block;" aria-label="{{ __('User') }}">
            <option value="">{{ __('All users') }}</option>
            @foreach(['customer' => __('Customers'), 'merchant' => __('Merchants')] as $role => $label)
                @if($filterUsers->has($role))
                <optgroup label="{{ $label }}">
                    @foreach($filterUsers[$role] as $fu)
                        <option value="{{ $fu->id }}" @selected($userId === $fu->id)>{{ $fu->username }}{{ $fu->name && $fu->name !== $fu->username ? ' — '.$fu->name : '' }}</option>
                    @endforeach
                </optgroup>
                @endif
            @endforeach
        </select>
        @endif
    </form>
    @if(auth()->user()->isCustomer())
        <a href="{{ route('settlements.create') }}" class="btn">{{ __('+ New settlement') }}</a>
    @endif
</div>

@if($settlements->isEmpty())
    <div class="empty">{{ __('No settlements yet.') }}</div>
@else
<div class="table-wrap"><table>
    <thead>
        <tr><th>#</th><th>{{ __('Agent') }}</th><th>{{ __('To bank') }}</th><th class="right">{{ __('Payin') }}</th><th class="right">{{ __('Payout') }}</th>
            <th class="right">{{ __('Total') }}</th><th>{{ __('Merchants') }}</th><th>{{ __('Status') }}</th><th>{{ __('Submitted') }}</th><th class="right"></th></tr>
    </thead>
    <tbody>
        @foreach($settlements as $s)
        <tr>
            <td data-label="#"><a href="#" data-settlement="{{ route('settlements.details', $s) }}"><strong>#{{ $s->id }}</strong></a></td>
            <td data-label="Agent">{{ $s->user->username }}</td>
            <td data-label="To bank">{{ $s->settlementBank?->bank?->name ?? '—' }}<div class="muted">{{ $s->settlementBank?->account_no }}</div></td>
            <td data-label="Payin" class="right">{{ number_format($s->payin_amount,2) }}</td>
            <td data-label="Payout" class="right">{{ number_format($s->payout_amount,2) }}</td>
            <td data-label="Total" class="right"><strong>{{ number_format($s->total_amount,2) }}</strong></td>
            <td data-label="Merchants" class="muted">{{ $s->items->count() }}</td>
            <td data-label="Status"><span class="tag {{ $s->status }}">{{ __(ucfirst($s->status)) }}</span></td>
            <td data-label="Submitted" class="muted">{{ $s->created_at->diffForHumans() }}</td>
            <td class="right actions" style="white-space:nowrap;">
                @php($open = in_array($s->status, ['pending', 'processing'], true))
                <button type="button" class="btn sm {{ $canApprove && $open ? '' : 'ghost' }}"
                        data-settlement="{{ route('settlements.details', $s) }}">{{ $canApprove && $open ? __('Process') : __('View') }}</button>
                @if($s->status === 'processing' && $s->processor)
                    <div class="muted" style="font-size:11px;margin-top:3px;">{{ __('by') }} {{ $s->processor->username }}</div>
                @endif
            </td>
        </tr>
        @endforeach
    </tbody>
</table></div>
<div>{{ $settlements->links() }}</div>
@endif

@include('partials.settlement-modal')
@endsection
