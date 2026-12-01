@extends('layouts.app')

@section('page_title', 'Settings')

@section('content')
{{-- profile-first --}}
<div style="margin-bottom:18px;">@include('profile._account')</div>
<div class="layout-with-panel">
    <div class="card">
        <h2>Shop Settings</h2>
        <p class="sub">These values apply across the app.</p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('put')

            <div class="form-row">
                <label class="field-label">Shop name <span class="req">*</span></label>
                <input type="text" name="shop_name" value="{{ old('shop_name', $settings['shop_name']) }}" class="input" required>
            </div>
            <div class="form-row">
                <label class="field-label">Currency <span class="req">*</span></label>
                <input type="text" name="currency" value="{{ old('currency', $settings['currency']) }}" class="input" required>
            </div>
            <div class="form-row">
                <label class="field-label">Tax &amp; service (%)</label>
                <input type="number" name="tax_percent" step="0.5" min="0" max="100" value="{{ old('tax_percent', $settings['tax_percent']) }}" class="input">
            </div>
            <div class="form-row">
                <label style="display:flex; align-items:center; gap:10px; font-weight:700; font-size:13px;">
                    <input type="checkbox" name="low_stock_alerts" value="1" {{ $settings['low_stock_alerts'] ? 'checked' : '' }} style="accent-color:var(--brand); width:16px; height:16px;">
                    Enable low stock alerts
                </label>
            </div>

            <button type="submit" class="btn btn-primary">Save settings</button>
        </form>
    </div>

    <div class="stack">
        <div class="card">
            <h2>Activity Log</h2>
            <p class="sub">All system events are recorded automatically.</p>
            <a href="{{ route('logs.index') }}" class="btn btn-outline btn-sm">View full activity log</a>
        </div>
    </div>
</div>
@endsection
