@extends('layouts.app')

@section('page_title', 'Inventory')

@php
    $statusBar = ['ok' => 'bar-green', 'low' => 'bar-orange', 'out' => 'bar-red'];
    $statusBadge = ['low' => ['badge-orange', 'Low Stock'], 'out' => ['badge-red', 'Out of stock']];
@endphp

@section('content')
<div class="grid-4" style="grid-template-columns:repeat({{ $canManage ? 4 : 3 }}, 1fr);">
    <div class="stat pink">
        <div><div class="label">Tracked Products</div><div class="value">{{ $products->count() }}</div></div>
        <div class="icon-box" style="background:var(--brand); color:#fff;"><x-icon name="inventory"/></div>
    </div>
    <div class="stat yellow">
        <div><div class="label">Low Stock</div><div class="value">{{ $lowStock + $rawLow }}</div><div class="delta flat">{{ $limit }} or below</div></div>
        <div class="icon-box" style="background:var(--orange); color:#fff;"><x-icon name="alert"/></div>
    </div>
    <div class="stat pink">
        <div><div class="label">Out of Stock</div><div class="value">{{ $outOfStock + $rawOut }}</div></div>
        <div class="icon-box" style="background:var(--red); color:#fff;"><x-icon name="alert"/></div>
    </div>
    @if ($canManage)
        <div class="stat green">
            <div><div class="label">Stock Value</div><div class="value">₱{{ number_format($stockValue, 2) }}</div></div>
            <div class="icon-box" style="background:var(--green); color:#fff;"><x-icon name="money"/></div>
        </div>
    @endif
</div>

{{-- Tabs --}}
<div class="inv-tabs no-print">
    <a href="{{ route('inventory.index') }}" class="inv-tab {{ $tab === 'products' ? 'active' : '' }}">Products <span>{{ $products->count() }}</span></a>
    <a href="{{ route('inventory.index', ['tab' => 'raw']) }}" class="inv-tab {{ $tab === 'raw' ? 'active' : '' }}">Raw Materials <span>{{ $materials->count() }}</span></a>
</div>

{{-- Stock level color legend --}}
<div class="inv-legend">
    <b>Stock level:</b>
    <span><i style="background:var(--green);"></i> Green — In stock</span>
    <span><i style="background:var(--orange);"></i> Orange — Low stock ({{ $limit }} or below)</span>
    <span><i style="background:var(--red);"></i> Red — Out of stock</span>
</div>

@if ($tab === 'products')
<div class="card">
    <div class="card-head">
        <div>
            <h2>Stock Levels</h2>
            <p class="sub" style="margin:0;">{{ $canManage ? 'Use Stock In / Stock Out to adjust stock' : 'View only — ask the admin to restock' }}</p>
        </div>
        <form method="GET" action="{{ route('inventory.index') }}" class="input-icon" style="width:260px;">
            <x-icon name="search"/>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or stock no..." class="input">
        </form>
    </div>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr><th>Stock No.</th><th>Product</th><th>Category</th><th>Current Stock</th><th>Stock Level</th>@if ($canManage)<th>Actions</th>@endif</tr>
            </thead>
            <tbody>
                @forelse ($products as $p)
                    @php $st = $p->stockStatus(); @endphp
                    <tr>
                        <td><b style="color:var(--muted);">{{ $p->stock_no ?: '—' }}</b></td>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div class="thumb" style="width:36px; height:36px; border-radius:9px; background:#F3F4F8; border:1px solid var(--line); display:flex; align-items:center; justify-content:center; overflow:hidden;">
                                    @if ($p->image)<img src="{{ asset('storage/'.$p->image) }}" style="width:100%; height:100%; object-fit:cover;">@else <x-icon name="box"/> @endif
                                </div>
                                <b>{{ $p->name }}</b>
                            </div>
                        </td>
                        <td><span class="tag tag-blue">{{ $p->category }}</span></td>
                        <td>{{ $p->stock }} pcs @isset($statusBadge[$st])<span class="badge {{ $statusBadge[$st][0] }}">{{ $statusBadge[$st][1] }}</span>@endisset</td>
                        <td style="min-width:140px;">
                            <div class="bar {{ $statusBar[$st] }}"><span style="width: {{ max(5, $p->stockPercent()) }}%"></span></div>
                        </td>
                        @if ($canManage)
                        <td>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="btn btn-green btn-sm stock-btn" data-mode="in" data-url="{{ route('inventory.restock', $p) }}" data-name="{{ $p->name }}" data-unit="pcs" data-step="1" data-max="">+ Stock In</button>
                                <button type="button" class="btn btn-danger-outline btn-sm stock-btn" data-mode="out" data-url="{{ route('inventory.stockout', $p) }}" data-name="{{ $p->name }}" data-unit="pcs" data-step="1" data-max="{{ $p->stock }}">− Stock Out</button>
                            </div>
                        </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManage ? 6 : 5 }}" class="sub">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@else
<div class="card">
    <div class="card-head">
        <div>
            <h2>Raw Materials</h2>
            <p class="sub" style="margin:0;">Raw chicken, cooking oil, rice, sauces, and more</p>
        </div>
        <form method="GET" action="{{ route('inventory.index') }}" class="input-icon" style="width:260px;">
            <input type="hidden" name="tab" value="raw">
            <x-icon name="search"/>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or stock no..." class="input">
        </form>
    </div>

    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr><th>Stock No.</th><th>Material</th><th>Current Stock</th><th>Stock Level</th>@if ($canManage)<th>Actions</th>@endif</tr>
            </thead>
            <tbody>
                @forelse ($materials as $m)
                    @php $st = $m->stockStatus(); @endphp
                    <tr>
                        <td><b style="color:var(--muted);">{{ $m->stock_no ?: '—' }}</b></td>
                        <td><b>{{ $m->name }}</b></td>
                        <td>{{ $m->qty() }} {{ $m->unit }} @isset($statusBadge[$st])<span class="badge {{ $statusBadge[$st][0] }}">{{ $statusBadge[$st][1] }}</span>@endisset</td>
                        <td style="min-width:140px;">
                            <div class="bar {{ $statusBar[$st] }}"><span style="width: {{ max(5, $m->stockPercent()) }}%"></span></div>
                        </td>
                        @if ($canManage)
                        <td>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <button type="button" class="btn btn-green btn-sm stock-btn" data-mode="in" data-url="{{ route('raw.stockin', $m) }}" data-name="{{ $m->name }}" data-unit="{{ $m->unit }}" data-step="0.01" data-max="">+ Stock In</button>
                                <button type="button" class="btn btn-danger-outline btn-sm stock-btn" data-mode="out" data-url="{{ route('raw.stockout', $m) }}" data-name="{{ $m->name }}" data-unit="{{ $m->unit }}" data-step="0.01" data-max="{{ $m->qty() }}">− Stock Out</button>
                                <form method="POST" action="{{ route('raw.destroy', $m) }}" onsubmit="return confirm('Delete raw material {{ addslashes($m->name) }}?');">
                                    @csrf
                                    @method('delete')
                                    <button type="submit" class="icon-btn del" title="Delete"><x-icon name="trash"/></button>
                                </form>
                            </div>
                        </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canManage ? 5 : 4 }}" class="sub">No raw materials found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($canManage)
<div class="card" style="margin-top:20px;">
    <div class="card-head"><h2>Add Raw Material</h2></div>
    <form method="POST" action="{{ route('raw.store') }}" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
        @csrf
        <div class="form-row" style="flex:2; min-width:180px; margin:0;">
            <label class="field-label">Name <span class="req">*</span></label>
            <input type="text" name="name" class="input" value="{{ old('name') }}" placeholder="e.g. Disposable Cups, Chili Oil" required>
        </div>
        <div class="form-row" style="flex:1; min-width:110px; margin:0;">
            <label class="field-label">Unit <span class="req">*</span></label>
            <select name="unit" class="input">
                @foreach (\App\Models\RawMaterial::UNITS as $unit)
                    <option value="{{ $unit }}" {{ old('unit') === $unit ? 'selected' : '' }}>{{ $unit }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-row" style="flex:1; min-width:120px; margin:0;">
            <label class="field-label">Starting stock</label>
            <input type="number" name="stock" class="input" min="0" step="0.01" value="{{ old('stock', 0) }}">
        </div>
        <button type="submit" class="btn btn-primary" style="height:42px;">+ Add</button>
    </form>
</div>
@endif
@endif

@if ($canManage)
{{-- Stock In / Stock Out dialog --}}
<div id="stock-back" class="stock-back no-print">
    <form method="POST" id="stock-form" class="stock-card">
        @csrf
        <h3 id="stock-title" style="margin:0 0 2px; font-size:18px;"></h3>
        <p class="sub" id="stock-sub" style="margin:0 0 14px;"></p>
        <div class="form-row">
            <label class="field-label" for="stock-qty">Quantity <span id="stock-unit" style="color:var(--muted); font-weight:500;"></span></label>
            <input type="number" name="qty" id="stock-qty" class="input" min="1" value="1" required>
        </div>
        <div class="form-row" id="stock-reason-row">
            <label class="field-label" for="stock-reason">Reason <span style="color:var(--muted); font-weight:500;">(optional)</span></label>
            <input type="text" name="reason" id="stock-reason" class="input" maxlength="100" placeholder="e.g. Expired, damaged, own use">
        </div>
        <div style="display:flex; gap:10px;">
            <button type="button" class="btn btn-ghost" id="stock-cancel" style="flex:1;">Cancel</button>
            <button type="submit" class="btn" id="stock-submit" style="flex:1;"></button>
        </div>
    </form>
</div>
@endif

<style>
    .inv-tabs { display:flex; gap:8px; margin:20px 0 12px; }
    .inv-tab { padding:9px 18px; border-radius:999px; background:#fff; border:1px solid var(--line); color:var(--text); font-weight:700; font-size:13px; text-decoration:none; }
    .inv-tab span { background:#F0F1F4; color:var(--muted); border-radius:999px; padding:1px 8px; margin-left:6px; font-size:11px; }
    .inv-tab.active { background:var(--brand); border-color:var(--brand); color:#fff; }
    .inv-tab.active span { background:rgba(255,255,255,.25); color:#fff; }
    .inv-legend { display:flex; flex-wrap:wrap; gap:8px 18px; align-items:center; font-size:12.5px; color:var(--muted); background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 16px; margin-bottom:16px; }
    .inv-legend b { color:var(--text); }
    .inv-legend i { display:inline-block; width:11px; height:11px; border-radius:50%; margin-right:6px; vertical-align:-1px; }
    .stock-back { position:fixed; inset:0; background:rgba(15,18,30,.55); z-index:1300; display:none; align-items:center; justify-content:center; padding:16px; }
    .stock-back.show { display:flex; }
    .stock-card { background:#fff; color:#1f2430; border-radius:16px; width:100%; max-width:360px; padding:22px; box-shadow:0 20px 50px rgba(0,0,0,.3); }
</style>
@endsection

@section('scripts')
@if ($canManage)
<script>
(function () {
    var back = document.getElementById('stock-back'), form = document.getElementById('stock-form');
    var qty = document.getElementById('stock-qty'), submit = document.getElementById('stock-submit');

    document.querySelectorAll('.stock-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var d = btn.dataset, isOut = d.mode === 'out';
            form.action = d.url;
            document.getElementById('stock-title').textContent = (isOut ? 'Stock Out' : 'Stock In') + ' — ' + d.name;
            document.getElementById('stock-sub').textContent = isOut ? 'Remove stock (cannot exceed the available amount).' : 'Add stock.';
            document.getElementById('stock-unit').textContent = '(' + d.unit + ')';
            document.getElementById('stock-reason-row').style.display = isOut ? '' : 'none';
            document.getElementById('stock-reason').value = '';
            qty.step = d.step; qty.min = d.step; qty.value = d.step === '1' ? 1 : 1;
            if (isOut && d.max !== '') { qty.max = d.max; } else { qty.removeAttribute('max'); }
            submit.textContent = isOut ? '− Stock Out' : '+ Stock In';
            submit.className = 'btn ' + (isOut ? 'btn-primary' : 'btn-green');
            back.classList.add('show');
            qty.focus(); qty.select();
        });
    });

    function close() { back.classList.remove('show'); }
    document.getElementById('stock-cancel').addEventListener('click', close);
    back.addEventListener('click', function (e) { if (e.target === back) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();
</script>
@endif
@endsection
