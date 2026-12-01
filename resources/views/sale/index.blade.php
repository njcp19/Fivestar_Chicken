@extends('layouts.app')

@section('page_title', 'Sales')

@php
$salesDelta = $yesterdaySales > 0 ? round((($todaySales - $yesterdaySales) / $yesterdaySales) * 100) : ($todaySales > 0 ? 100 : 0);
$ordersDelta = $yesterdayOrders > 0 ? round((($todayOrders - $yesterdayOrders) / $yesterdayOrders) * 100) : ($todayOrders > 0 ? 100 : 0);
@endphp

@section('content')
<div class="grid-2" style="margin-bottom:20px; grid-template-columns:1fr;">
    <div class="stack">
        <div class="card">
            <div class="card-head">
                <h2>Top Products</h2>
                <a href="{{ route('sale.pos') }}" class="link-brand" style="font-size:12.5px;">Sell now</a>
            </div>
            @forelse ($topProducts as $p)
                <div class="list-row">
                    <div class="thumb">
                        @if ($p->image)
                            <img src="{{ asset('storage/'.$p->image) }}" alt="{{ $p->name }}">
                        @else
                            <x-icon name="box"/>
                        @endif
                    </div>
                    <div class="meta" style="flex:1;">
                        <div class="n">{{ $p->name }}</div>
                        <div class="s">{{ (int) $p->sold_qty }} sold - {{ $p->stock }} in stock</div>
                        <div class="bar bar-brand" style="margin-top:6px;"><span style="width: {{ $maxQty > 0 && $p->sold_qty > 0 ? max(8, round(($p->sold_qty / $maxQty) * 100)) : 6 }}%"></span></div>
                    </div>
                </div>
            @empty
                <p class="sub">No products yet.</p>
            @endforelse
        </div>

        <div class="card">
            <div class="card-head"><h2>Quick Actions</h2></div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <a href="{{ route('sale.pos') }}" class="btn btn-primary" style="padding:24px 12px;">New Sale</a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('products.index') }}" class="btn btn-orange" style="padding:24px 12px;">Add Product</a>
                    <a href="{{ route('inventory.index') }}" class="btn btn-dark" style="padding:24px 12px;">Check Inventory</a>
                    <a href="{{ route('reports.index') }}" class="btn btn-ghost" style="padding:24px 12px; background:#fff; border:1.5px solid var(--line);">View Reports</a>
                @else
                    <a href="{{ route('inventory.index') }}" class="btn btn-dark" style="padding:24px 12px;">Check Inventory</a>
                    <a href="{{ route('transactions.index') }}" class="btn btn-ghost" style="padding:24px 12px; background:#fff; border:1.5px solid var(--line);">View Transactions</a>
                    <a href="{{ route('reports.index') }}" class="btn btn-orange" style="padding:24px 12px;">My Daily Report</a>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2>Today's Summary</h2></div>
            <div class="kv"><span class="k">Total Sales</span><span class="v">₱{{ number_format($todaySales, 2) }}</span></div>
            <div class="kv"><span class="k">Total Orders</span><span class="v">{{ $todayOrders }}</span></div>
            <div class="kv"><span class="k">Total Sold Products</span><span class="v">{{ $totalSoldProducts }}</span></div>
        </div>
    </div>
</div>

<div class="grid-2-eq">
    <div class="card">
        <div class="card-head"><h2>Recent Sales</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr><th>Time</th><th>Order ID</th><th>Product</th><th>Qty</th><th>Total</th><th>Payment</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($recentSales as $item)
                        <tr>
                            <td>{{ $item->created_at->format('g:i A') }}</td>
                            <td>#{{ $item->order->order_code }}</td>
                            <td>{{ $item->product_name }}</td>
                            <td>{{ $item->qty }}</td>
                            <td>₱{{ number_format($item->total, 2) }}</td>
                            <td>{{ ucfirst($item->order->payment_method) }}</td>
                            <td><span class="badge badge-{{ $item->order->status === 'completed' ? 'green' : ($item->order->status === 'pending' ? 'yellow' : 'red') }}">{{ ucfirst($item->order->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="sub">No sales recorded today yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head"><h2>Recent Transactions</h2></div>
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>Date &amp; Time</th><th>Type</th><th>Details</th><th>User</th></tr></thead>
                    <tbody>
                        @forelse ($recentTransactions as $log)
                            <tr>
                                <td>{{ $log->created_at->format('M j, g:i A') }}</td>
                                <td>
                                    <span class="badge {{ in_array($log->type, ['sale', 'refund']) ? 'badge-pink' : ($log->type === 'in_stock' ? 'badge-blue' : ($log->type === 'out_stock' ? 'badge-purple' : 'badge-gray')) }}">
                                        {{ ucfirst(str_replace('_', ' ', $log->type)) }}
                                    </span>
                                </td>
                                <td>{{ $log->details }}<div class="sub" style="margin:2px 0 0; font-size:11px;">{{ $log->actorLine() }}</div></td>
                                <td>{{ $log->user?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="sub">No activity yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="border-color:var(--red-soft);">
            <div class="card-head"><h2>Low Stock Alert</h2></div>
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>Product</th><th>Current Stock</th><th>Low Stock Limit</th></tr></thead>
                    <tbody>
                        @forelse ($lowStock as $p)
                            <tr>
                                <td>{{ $p->name }}</td>
                                <td>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span>{{ $p->stock }} pcs</span>
                                        <div class="bar {{ $p->stock <= 0 ? 'bar-red' : 'bar-orange' }}" style="width:80px;"><span style="width: {{ max(6, $p->stockPercent()) }}%"></span></div>
                                    </div>
                                </td>
                                <td>{{ \App\Models\Product::LOW_STOCK_LIMIT }} pcs</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="sub">All products are well stocked. ✅</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
