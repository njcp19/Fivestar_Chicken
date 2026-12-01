@extends('layouts.app')

@section('page_title', 'Dashboard')

@php
$salesDelta = $yesterdaySales > 0 ? round((($todaySales - $yesterdaySales) / $yesterdaySales) * 100) : ($todaySales > 0 ? 100 : 0);
$ordersDelta = $yesterdayOrders > 0 ? round((($todayOrders - $yesterdayOrders) / $yesterdayOrders) * 100) : ($todayOrders > 0 ? 100 : 0);
@endphp

@section('content')
<div class="grid-4">
    <div class="stat pink">
        <div>
            <div class="label">Today's Sales</div>
            <div class="value">₱{{ number_format($todaySales, 2) }}</div>
            <div class="delta {{ $salesDelta >= 0 ? 'up' : 'down' }}">{{ $salesDelta >= 0 ? '↗' : '↘' }} {{ abs($salesDelta) }}% <span class="flat">vs. yesterday</span></div>
        </div>
        <div class="icon-box" style="background:var(--brand); color:#fff;"><x-icon name="money"/></div>
    </div>

    <div class="stat yellow">
        <div>
            <div class="label">Today's Orders</div>
            <div class="value">{{ $todayOrders }}</div>
            <div class="delta {{ $ordersDelta >= 0 ? 'up' : 'down' }}">{{ $ordersDelta >= 0 ? '↗' : '↘' }} {{ abs($ordersDelta) }}% <span class="flat">vs. yesterday</span></div>
        </div>
        <div class="icon-box" style="background:var(--orange); color:#fff;"><x-icon name="sales"/></div>
    </div>

    <div class="stat pink">
        <div>
            <div class="label">Total Products</div>
            <div class="value">{{ $totalProducts }}</div>
            <div class="delta flat">0% no change</div>
        </div>
        <div class="icon-box" style="background:var(--brand); color:#fff;"><x-icon name="box"/></div>
    </div>

    <div class="stat yellow">
        <div>
            <div class="label">Low Stock Items</div>
            <div class="value">{{ $lowStockItems }}</div>
            <div class="delta down">↘ {{ $lowStockItems > 0 ? 'needs restock' : 'all good' }}</div>
        </div>
        <div class="icon-box" style="background:var(--orange); color:#fff;"><x-icon name="inventory"/></div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:20px;">
    @include('partials.sales-chart')

    <div class="card">
        <div class="card-head">
            <h2>Inventory Status</h2>
            <a href="{{ route('inventory.index') }}" class="link-brand" style="font-size:12.5px;">View All</a>
        </div>
        @forelse ($inventory as $item)
            <div class="list-row">
                <div class="thumb">
                    @if ($item->image)
                        <img src="{{ asset('storage/'.$item->image) }}" alt="{{ $item->name }}">
                    @else
                        <x-icon name="box"/>
                    @endif
                </div>
                <div class="meta" style="flex:1;">
                    <div class="n">{{ $item->name }}</div>
                    <div class="s">{{ $item->stock }} pcs</div>
                    <div class="bar {{ $item->stock <= 0 ? 'bar-red' : ($item->isLowStock() ? 'bar-orange' : 'bar-green') }}" style="margin-top:6px;">
                        <span style="width: {{ max(4, $item->stockPercent()) }}%"></span>
                    </div>
                </div>
            </div>
        @empty
            <p class="sub">No products yet.</p>
        @endforelse
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Recent Sales</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr><th>Order ID</th><th>Product</th><th>Quantity</th><th>Total</th><th>Payment</th><th>Status</th><th>Date &amp; Time</th></tr>
                </thead>
                <tbody>
                    @forelse ($recentSales as $item)
                        <tr>
                            <td>#{{ $item->order->order_code }}</td>
                            <td>{{ $item->product_name }}</td>
                            <td>{{ $item->qty }}</td>
                            <td>₱{{ number_format($item->total, 2) }}</td>
                            <td>{{ ucfirst($item->order->payment_method) }}</td>
                            <td><span class="badge badge-{{ $item->order->status === 'completed' ? 'green' : ($item->order->status === 'pending' ? 'yellow' : 'red') }}">{{ ucfirst($item->order->status) }}</span></td>
                            <td>{{ $item->order->created_at->format('M j, g:i A') }}</td>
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
            <div class="card-head">
                <h2>Top Products</h2>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('products.index') }}" class="link-brand" style="font-size:12.5px;">View All</a>
                @endif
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
                    <div class="meta">
                        <div class="n">{{ $p->name }}</div>
                        <div class="s">{{ (int) $p->sold_qty }} sold - {{ $p->stock }} in stock</div>
                    </div>
                </div>
            @empty
                <p class="sub">No products yet.</p>
            @endforelse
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
