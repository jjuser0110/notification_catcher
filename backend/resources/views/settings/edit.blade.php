@extends('layouts.sidebar')
@section('title', 'Master Settings')

@section('content')
<div class="page-head"><h1>Master Settings</h1></div>

<form method="POST" action="{{ route('master_settings.update') }}" class="form-card">
    @csrf @method('PUT')
    <div class="fc-head">
        <h2>Platform settings</h2>
        <p>Switching a service off puts it in maintenance — every API call for it is rejected.</p>
    </div>
    <div class="fc-body">
        <div class="form-section">Services</div>
        <div class="switches">
            <label class="switch"><input type="checkbox" name="payin_enabled" value="1" @checked($settings->payin_enabled)>
                <span>Payin<small>{{ $settings->payin_enabled ? 'Live' : 'Maintenance' }}</small></span></label>
            <label class="switch"><input type="checkbox" name="payout_enabled" value="1" @checked($settings->payout_enabled)>
                <span>Payout<small>{{ $settings->payout_enabled ? 'Live' : 'Maintenance' }}</small></span></label>
        </div>

        <div class="form-section">Payin rates (%)</div>
        <div class="row">
            <div class="field"><label>Cost</label><input type="number" step="0.01" name="payin_cost_rate" value="{{ $settings->payin_cost_rate }}"></div>
            <div class="field"><label>Default</label><input type="number" step="0.01" name="payin_default_rate" value="{{ $settings->payin_default_rate }}"></div>
            <div class="field"><label>Max</label><input type="number" step="0.01" name="payin_max_rate" value="{{ $settings->payin_max_rate }}"></div>
        </div>
        <p class="hint" style="margin:-6px 0 14px;">Customers can be given a payin rate between default and max.</p>

        <div class="form-section">Payout rates (%)</div>
        <div class="row">
            <div class="field"><label>Cost</label><input type="number" step="0.01" name="payout_cost_rate" value="{{ $settings->payout_cost_rate }}"></div>
            <div class="field"><label>Default</label><input type="number" step="0.01" name="payout_default_rate" value="{{ $settings->payout_default_rate }}"></div>
            <div class="field"><label>Max</label><input type="number" step="0.01" name="payout_max_rate" value="{{ $settings->payout_max_rate }}"></div>
        </div>
    </div>
    <div class="fc-foot"><button class="btn" type="submit">Save settings</button></div>
</form>
@endsection
