@extends('layouts.app')

@section('page_title', 'Transactions')

@section('content')
<div class="filters no-print">
    <form method="GET" action="{{ route('transactions.index') }}" class="filters-form">
        <div class="input-icon grow">
            <x-icon name="search"/>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by Order ID or Reference No..." class="input">
        </div>
        @php $range = request('range', 'all'); @endphp
        <select name="range" class="input" onchange="this.form.submit()">
            <option value="all" {{ $range === 'all' ? 'selected' : '' }}>All time</option>
            <option value="today" {{ $range === 'today' ? 'selected' : '' }}>Today</option>
            <option value="7d" {{ $range === '7d' ? 'selected' : '' }}>Last 7 days</option>
            <option value="30d" {{ $range === '30d' ? 'selected' : '' }}>Last 30 days</option>
        </select>
        <select name="payment" class="input" onchange="this.form.submit()">
            <option value="">All Payment Methods</option>
            <option value="cash" {{ request('payment') === 'cash' ? 'selected' : '' }}>Cash</option>
            <option value="gcash" {{ request('payment') === 'gcash' ? 'selected' : '' }}>GCash</option>
            <option value="card" {{ request('payment') === 'card' ? 'selected' : '' }}>Card</option>
        </select>
        <select name="status" class="input" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="refunded" {{ request('status') === 'refunded' ? 'selected' : '' }}>Refunded</option>
            <option value="voided" {{ request('status') === 'voided' ? 'selected' : '' }}>Voided</option>
        </select>
    </form>
    @if (auth()->user()->isAdmin())
        <a href="{{ route('reports.index') }}" class="btn btn-primary filters-action"><x-icon name="reports"/> Daily Report</a>
    @endif
</div>

<div class="grid-4">
    <div class="stat pink">
        <div><div class="label">Total Transactions</div><div class="value">{{ $totalTransactions }}</div><div class="delta flat">all records</div></div>
        <div class="icon-box" style="background:var(--brand); color:#fff;"><x-icon name="transactions"/></div>
    </div>
    <div class="stat green">
        <div><div class="label">Total Amount</div><div class="value">₱{{ number_format($totalAmount, 2) }}</div><div class="delta flat">completed + pending</div></div>
        <div class="icon-box" style="background:var(--green); color:#fff;"><x-icon name="money"/></div>
    </div>
    <div class="stat yellow">
        <div><div class="label">Pending Transactions</div><div class="value">{{ $pendingTransactions }}</div><div class="delta flat">awaiting payment</div></div>
        <div class="icon-box" style="background:var(--yellow); color:#fff;"><x-icon name="hourglass"/></div>
    </div>
    <div class="stat pink">
        <div><div class="label">Refunded / Voided</div><div class="value">{{ $refundedVoided }}</div><div class="delta flat">stock restored</div></div>
        <div class="icon-box" style="background:var(--red); color:#fff;"><x-icon name="refund"/></div>
    </div>
</div>

<div class="grid-3" style="margin-bottom:20px;">
    @foreach ($paymentCards as $key => $pc)
        <div class="paycard">
            <div class="icon-box" style="background:{{ $key === 'cash' ? 'var(--green-soft); color:var(--green)' : ($key === 'gcash' ? 'var(--blue-soft); color:var(--blue)' : 'var(--purple-soft); color:var(--purple)') }};">
                <x-icon name="{{ $key === 'cash' ? 'money' : ($key === 'gcash' ? 'phone' : 'card') }}"/>
            </div>
            <div class="meta">
                <div class="t">{{ $pc['label'] }}</div>
                <div class="c">{{ $pc['count'] }} transactions</div>
            </div>
            <div class="amount"><x-icon name="money"/> ₱{{ number_format($pc['total'], 2) }}</div>
        </div>
    @endforeach
</div>

<div class="layout-with-panel">
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Transactions</h2>
                <p class="sub" style="margin:0;">Showing recent transactions</p>
            </div>
            <a href="{{ route('transactions.index') }}" class="link-brand" style="font-size:12.5px;"><x-icon name="refresh" style="width:12px;height:12px;"/> Refresh Live Feed</a>
        </div>

        <div class="table-wrap">
            <table class="tbl tbl-compact">
                <thead>
                    <tr><th>TXN ID</th><th>Order ID</th><th>Customer Name</th><th>Items</th><th>Total</th><th>Payment</th><th>Ref / Txn No.</th><th>Handled by</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($orders as $o)
                        <tr class="clickable {{ $selected && $selected->id === $o->id ? 'selected' : '' }}" onclick="window.location='{{ route('transactions.index', ['order' => $o->id]) }}'">
                            <td class="txn-id">#{{ $o->txn_code }}</td>
                            <td>#{{ $o->order_code }}</td>
                            @php $named = filled($o->customer_name) && ! in_array($o->customer_name, ['Walk-in', '-'], true); @endphp
                            <td>{{ $named ? $o->customer_name : '-' }}</td>
                            <td class="cell-trunc">{{ $o->firstItem() ? $o->firstItem()->product_name.' × '.$o->firstItem()->qty : '—' }}{{ $o->items->count() > 1 ? ' +'.($o->items->count() - 1) : '' }}</td>
                            <td>₱{{ number_format($o->total, 2) }}</td>
                            <td><span class="badge badge-{{ $o->payment_method === 'cash' ? 'green' : ($o->payment_method === 'gcash' ? 'blue' : 'purple') }}">{{ ucfirst($o->payment_method) }}</span></td>
                            <td>{{ $o->ref_no ?: '—' }}</td>
                            <td>
                                @foreach ($o->actorLines() as $line)
                                    <div style="font-size:11.5px; white-space:nowrap; {{ $loop->first ? '' : 'color:var(--red); font-weight:600;' }}">{{ $loop->first ? \Illuminate\Support\Str::after($line, 'Processed by: ') : $line }}</div>
                                @endforeach
                            </td>
                            <td><span class="badge badge-{{ $o->status === 'completed' ? 'green' : ($o->status === 'pending' ? 'yellow' : 'red') }}">{{ ucfirst($o->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="sub">No transactions match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-foot">
            <span class="sub" style="margin:0;">Showing {{ $orders->firstItem() ?? 0 }} to {{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} transactions</span>
            {{ $orders->links('vendor.pagination.custom') }}
        </div>
    </div>

    <div class="card details-panel no-print">
        @if ($selected)
            <div class="card-head">
                <h2>Transaction Details <span class="badge badge-pink">#{{ $selected->order_code }}</span></h2>
                <a href="{{ route('transactions.index') }}" class="icon-btn edit"><x-icon name="close"/></a>
            </div>

            <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                <div>
                    <div class="s" style="color:var(--muted); font-size:11px;">Order ID</div>
                    <b>#{{ $selected->order_code }}</b>
                </div>
                <div style="text-align:right;">
                    <div class="s" style="color:var(--muted); font-size:11px;">Transaction ID</div>
                    <b style="color:var(--brand);">#{{ $selected->txn_code }}</b>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; margin-bottom:14px;">
                <div>
                    <div class="s" style="color:var(--muted); font-size:11px;">Status</div>
                    <span class="badge badge-{{ $selected->status === 'completed' ? 'green' : ($selected->status === 'pending' ? 'yellow' : 'red') }}">{{ ucfirst($selected->status) }}</span>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; margin-bottom:14px;">
                <div>
                    <div class="s" style="color:var(--muted); font-size:11px;">Date &amp; Time</div>
                    <b style="font-size:12px;">{{ $selected->created_at->format('M j, Y, g:i A') }}</b>
                </div>
                <div style="text-align:right;">
                    <div class="s" style="color:var(--muted); font-size:11px;">Terminal</div>
                    <b style="font-size:12px;">{{ $selected->terminal }}</b>
                </div>
            </div>

            <div style="margin-bottom:14px;">
                @foreach ($selected->actorLines() as $line)
                    <div style="font-size:12px; font-weight:600; {{ $loop->first ? '' : 'color:var(--red);' }}">{{ $line }}</div>
                @endforeach
            </div>

            @if ($selected->refLabel())
                <div style="margin-bottom:14px;">
                    <div class="s" style="color:var(--muted); font-size:11px;">{{ $selected->refLabel() }}</div>
                    <b style="font-size:13px;">{{ $selected->ref_no ?: '—' }}</b>
                </div>
            @endif

            <div class="s" style="color:var(--muted); font-size:11px; font-weight:700; letter-spacing:.5px; margin-bottom:6px;">PURCHASED ITEMS</div>
            @foreach ($selected->items as $item)
                <div class="list-row">
                    <div class="thumb" style="background:var(--brand-soft); color:var(--brand); border:none;">
                        @if ($item->product?->image)
                            <img src="{{ asset('storage/'.$item->product->image) }}" alt="{{ $item->product_name }}">
                        @else
                            <x-icon name="box"/>
                        @endif
                    </div>
                    <div class="meta">
                        <div class="n">{{ $item->product_name }}</div>
                        <div class="s">Qty: {{ $item->qty }} × ₱{{ number_format($item->unit_price, 2) }}</div>
                    </div>
                    <div style="font-weight:800;">₱{{ number_format($item->total, 2) }}</div>
                </div>
            @endforeach

            <div style="margin-top:12px;">
                <div class="kv"><span class="k">Subtotal</span><span class="v">₱{{ number_format($selected->subtotal, 2) }}</span></div>
                <div class="kv"><span class="k">Discount</span><span class="v">₱{{ number_format($selected->discount, 2) }}</span></div>
                <div class="kv"><span class="k">Tax &amp; Service (included)</span><span class="v">₱{{ number_format($selected->tax, 2) }}</span></div>
                <div class="kv grand"><span>Total</span><span>₱{{ number_format($selected->total, 2) }}</span></div>
            </div>

            <div style="background:var(--green-soft); border-radius:10px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between; margin-top:12px;">
                <span style="color:var(--green); font-weight:700; display:flex; align-items:center; gap:8px; font-size:12.5px;"><x-icon name="check-circle"/> Paid via {{ ucfirst($selected->payment_method) }}</span>
                <span class="badge badge-green">{{ ucfirst($selected->status) }}</span>
            </div>

            <div style="display:flex; gap:10px; margin-top:16px;" class="no-print">
                @if (auth()->user()->role === 'cashier' && in_array($selected->status, ['completed', 'pending']))
                    <form method="POST" action="{{ route('transactions.refund', $selected) }}" onsubmit="return confirm('Refund order #{{ $selected->order_code }}? Stock will be restored.');">
                        @csrf
                        <button type="submit" class="btn btn-danger-outline"><x-icon name="refund"/> Refund</button>
                    </form>
                    <form method="POST" action="{{ route('transactions.void', $selected) }}" onsubmit="return confirm('Void order #{{ $selected->order_code }}? Stock will be restored.');">
                        @csrf
                        <button type="submit" class="btn btn-ghost">Void</button>
                    </form>
                @endif
            </div>
        @else
            <p class="sub">Select a transaction to view details.</p>
        @endif
    </div>
</div>
@endsection
