@extends('layouts.app')

@section('page_title', auth()->user()->isAdmin() ? 'Reports' : 'My Daily Report')

@section('content')
<style media="print">
    .topbar { display: none !important; }
    @page { size: A4 landscape; margin: 10mm; }
</style>
<style>
    .stock-table { width:100%; table-layout:fixed; border-collapse:collapse; color:#000; }
    .stock-table th, .stock-table td { border:1px solid #222; padding:4px 5px; font-size:9px; line-height:1.2; }
    .stock-table th { text-align:center; font-weight:700; }
    .stock-table td { text-align:right; }
    .stock-table td:first-child, .stock-table th:first-child { text-align:left; }
    .stock-table .sheet-category th { background:#eee; text-align:left; }
    .stock-table tfoot td { font-weight:800; border-top:1.5px solid #000; }
    .sheet-summary { display:flex; flex-wrap:wrap; justify-content:space-between; gap:8px 18px; margin-top:10px; font-size:10px; }
    .sheet-summary b { white-space:nowrap; }
    .report-sheet { background:#fff; color:#000; }
    .sheet-transactions { margin-top:14px; }
    .sheet-section-title { font-size:11px; font-weight:800; margin:0 0 6px; }
    .txn-table td, .txn-table th { text-align:left; }
    .txn-table td:last-child, .txn-table th:last-child { text-align:right; }
    .txn-table tfoot td:last-child { text-align:right; }
    @media print {
        .stock-table thead { display:table-header-group; }
        .stock-table tfoot { display:table-footer-group; }
        .stock-table tr { break-inside:avoid; }
        .stock-table th, .stock-table td { padding:3px 4px; font-size:8px; }
        .sheet-summary { font-size:9px; }
    }
</style>

@php
    $isRange = ! $from->isSameDay($to);
    $periodLabel = $isRange ? $from->format('M j, Y').' – '.$to->format('M j, Y') : $from->format('l, F j, Y');
    $reportTitle = $isRange ? 'Sales Report' : 'Daily Sales Report';
@endphp

<div class="report-toolbar no-print">
    <form method="GET" action="{{ route('reports.index') }}" id="report-form">
        <label class="field-label" for="report-from" style="margin:0;">Start Date</label>
        <input type="date" id="report-from" name="from" value="{{ $from->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" class="input" required>
        <label class="field-label" for="report-to" style="margin:0;">End Date</label>
        <input type="date" id="report-to" name="to" value="{{ $to->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" class="input" required>
        @if ($isAdmin)
            <label class="field-label" for="report-cashier" style="margin:0 0 0 12px;">Processed by</label>
            <select id="report-cashier" name="cashier" class="input" onchange="this.form.submit()">
                <option value="">All staff</option>
                @foreach ($cashierList as $c)
                    <option value="{{ $c->id }}" @selected($cashierId === $c->id)>{{ $c->cashier_id ? $c->cashier_id.' — ' : '' }}{{ $c->name }} ({{ ucfirst($c->role) }})</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="btn btn-primary">Apply</button>
        @unless ($from->isToday() && $to->isToday())
            <a href="{{ route('reports.index', array_filter(['cashier' => $isAdmin ? $cashierId : null])) }}" class="btn btn-ghost">Today</a>
        @endunless
    </form>
    <div class="report-actions">
        @if ($isAdmin)
            <a href="{{ route('reports.export', array_filter(['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'cashier' => $cashierId])) }}" class="btn btn-outline"><x-icon name="export"/> CSV</a>
        @endif
        <button type="button" id="btn-png" class="btn btn-outline"><x-icon name="export"/> Save PNG</button>
        <button type="button" id="btn-pdf" class="btn btn-outline"><x-icon name="export"/> Save PDF</button>
        <button type="button" id="btn-print" class="btn btn-primary"><x-icon name="print"/> Print Report</button>
    </div>
</div>

<div class="no-print">
    <div class="grid-4">
        <div class="stat pink">
            <div><div class="label">Gross Sales</div><div class="value">₱{{ number_format($daily['grossSales'], 2) }}</div><div class="delta flat">completed + pending</div></div>
            <div class="icon-box" style="background:var(--brand); color:#fff;"><x-icon name="money"/></div>
        </div>
        <div class="stat yellow">
            <div><div class="label">Orders</div><div class="value">{{ $daily['orderCount'] }}</div><div class="delta flat">{{ $daily['itemsQty'] }} items sold</div></div>
            <div class="icon-box" style="background:var(--orange); color:#fff;"><x-icon name="sales"/></div>
        </div>
        <div class="stat green">
            <div><div class="label">Average Sale</div><div class="value">₱{{ number_format($daily['avgSale'], 2) }}</div><div class="delta flat">per order</div></div>
            <div class="icon-box" style="background:var(--green); color:#fff;"><x-icon name="check-circle"/></div>
        </div>
        <div class="stat pink">
            <div><div class="label">Refunded / Voided</div><div class="value">{{ $daily['refundedCount'] + $daily['voidedCount'] }}</div><div class="delta flat">₱{{ number_format($daily['refundedTotal'] + $daily['voidedTotal'], 2) }}</div></div>
            <div class="icon-box" style="background:var(--red); color:#fff;"><x-icon name="refund"/></div>
        </div>
    </div>

    <div class="card" style="margin:20px 0;">
        <div class="card-head"><h2>Payment Methods</h2></div>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Method</th><th class="num">Transactions</th><th class="num">Total</th></tr></thead>
                <tbody>
                    @foreach ($daily['payments'] as $p)
                        <tr>
                            <td>{{ $p['label'] }}</td>
                            <td class="num">{{ $p['count'] }}</td>
                            <td class="num">₱{{ number_format($p['total'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><td>Total</td><td class="num">{{ $daily['orderCount'] }}</td><td class="num">₱{{ number_format($daily['grossSales'], 2) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<div class="report-sheet">
    <div class="print-only print-header">
        <div class="shop">{{ \App\Models\Setting::get('shop_name', 'Five Star Chicken Shop') }}</div>
        <div class="title">{{ $reportTitle }}</div>
        <div class="meta">{{ $periodLabel }} · {{ $scopeName ? 'Processed by: '.$scopeName : 'All staff' }} · Printed by {{ auth()->user()->name }} at {{ now()->format('M j, Y g:i A') }}</div>
    </div>

    <div class="table-wrap">
        <table class="stock-table">
            <colgroup>
                <col style="width:19%"><col style="width:6%"><col style="width:6%"><col style="width:9%">
                <col style="width:7%"><col style="width:8%"><col style="width:10%"><col style="width:13%">
                <col style="width:8%"><col style="width:14%">
            </colgroup>
            <thead>
                <tr>
                    <th>PRODUCT</th><th>BEG</th><th>END</th><th>GCASH/CARD</th><th>SOLD QTY</th>
                    <th>SRP</th><th>SALES AMT</th><th>PAHABOL (STOCK IN)</th><th>STOCK OUT</th><th>NOTES</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sheet['rows'] as $row)
                    @if ($row['type'] === 'category')
                        <tr class="sheet-category"><th colspan="10">{{ $row['name'] }}</th></tr>
                    @else
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['beg'] }}</td>
                            <td>{{ $row['end'] }}</td>
                            <td>{{ $row['nonCashIn'] }}</td>
                            <td>{{ $row['soldQty'] }}</td>
                            <td>₱{{ number_format($row['srp'], 2) }}</td>
                            <td>₱{{ number_format($row['salesAmt'], 2) }}</td>
                            <td>{{ $row['stockIn'] }}</td>
                            <td>{{ $row['stockOut'] }}</td>
                            <td>&nbsp;</td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="10" style="text-align:center;">No products found.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td>TOTAL</td><td></td><td></td>
                    <td>{{ $sheet['totals']['nonCashIn'] }}</td>
                    <td>{{ $sheet['totals']['soldQty'] }}</td>
                    <td></td>
                    <td>₱{{ number_format($sheet['totals']['salesAmt'], 2) }}</td>
                    <td>{{ $sheet['totals']['stockIn'] }}</td>
                    <td>{{ $sheet['totals']['stockOut'] }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="sheet-summary">
        <b>Gross Sales: ₱{{ number_format($daily['grossSales'], 2) }}</b>
        @foreach (['cash' => 'Cash', 'gcash' => 'GCash', 'card' => 'Card'] as $key => $label)
            <b>{{ $label }}: ₱{{ number_format($daily['payments'][$key]['total'] ?? 0, 2) }}</b>
        @endforeach
        <b>Refunded: {{ $daily['refundedCount'] }} / Voided: {{ $daily['voidedCount'] }}</b>
    </div>

    <div class="print-only sheet-transactions">
        <h3 class="sheet-section-title">Transactions · {{ $periodLabel }} · {{ $daily['orders']->count() }} {{ \Illuminate\Support\Str::plural('record', $daily['orders']->count()) }}</h3>
        <table class="stock-table txn-table">
            <thead>
                <tr><th>{{ $isRange ? 'Date & Time' : 'Time' }}</th><th>TXN ID</th><th>Order ID</th><th>Customer</th><th>Items</th><th>Payment</th><th>Processed by</th><th>Status</th><th>Total</th></tr>
            </thead>
            <tbody>
                @forelse ($daily['orders'] as $o)
                    <tr>
                        <td>{{ $o->created_at->format($isRange ? 'M j, Y g:i A' : 'g:i A') }}</td>
                        <td>#{{ $o->txn_code }}</td>
                        <td>#{{ $o->order_code }}</td>
                        <td>{{ $o->customer_name }}</td>
                        <td>{{ $o->itemsSummary() ?: '—' }}</td>
                        <td>{{ ucfirst($o->payment_method) }}</td>
                        <td>{{ $o->user?->name ?? '—' }}</td>
                        <td>{{ ucfirst($o->status) }}</td>
                        <td>₱{{ number_format($o->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;">No transactions in this period.</td></tr>
                @endforelse
            </tbody>
            @if ($daily['orders']->isNotEmpty())
                <tfoot>
                    <tr><td colspan="8" style="text-align:left;">Gross sales (excluding refunded / voided)</td><td>₱{{ number_format($daily['grossSales'], 2) }}</td></tr>
                </tfoot>
            @endif
        </table>
    </div>

    <div class="print-only print-signatures">
        <div><b>{{ auth()->user()->name }}{{ auth()->user()->idLabel() ? ' ('.auth()->user()->idLabel().')' : '' }}</b><span>Prepared by</span></div>
        <div><b>&nbsp;</b><span>Checked by</span></div>
    </div>
</div>

<div class="no-print card" style="margin-top:20px;">
    <div class="card-head">
        <div>
            <h2>Transactions</h2>
            <p class="sub" style="margin:0;">{{ $periodLabel }} · {{ $daily['orders']->count() }} {{ \Illuminate\Support\Str::plural('record', $daily['orders']->count()) }}</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="tbl tbl-compact">
            <thead>
                <tr><th>{{ $isRange ? 'Date & Time' : 'Time' }}</th><th>TXN ID</th><th>Order ID</th><th>Customer</th><th>Items</th><th>Payment</th><th>Processed by</th><th>Status</th><th class="num">Total</th></tr>
            </thead>
            <tbody>
                @forelse ($daily['orders'] as $o)
                    <tr>
                        <td>{{ $o->created_at->format($isRange ? 'M j, Y g:i A' : 'g:i A') }}</td>
                        <td class="txn-id">#{{ $o->txn_code }}</td>
                        <td>#{{ $o->order_code }}</td>
                        <td>{{ $o->customer_name }}</td>
                        <td class="cell-trunc">{{ $o->itemsSummary() ?: '—' }}</td>
                        <td>{{ ucfirst($o->payment_method) }}</td>
                        <td>{{ $o->user?->name ?? '—' }}</td>
                        <td><span class="badge badge-{{ $o->status === 'completed' ? 'green' : ($o->status === 'pending' ? 'yellow' : 'red') }}">{{ ucfirst($o->status) }}</span></td>
                        <td class="num">₱{{ number_format($o->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="sub">No transactions in this period.</td></tr>
                @endforelse
            </tbody>
            @if ($daily['orders']->isNotEmpty())
                <tfoot>
                    <tr><td colspan="8">Gross sales (excluding refunded / voided)</td><td class="num">₱{{ number_format($daily['grossSales'], 2) }}</td></tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

@if ($isAdmin)
<div class="no-print">
    <div class="section-title">Weekly Overview <span class="sub">last 7 days</span></div>

    <div class="grid-4">
        <div class="stat pink">
            <div><div class="label">Total Sales (7 days)</div><div class="value">₱{{ number_format($totalSales, 2) }}</div></div>
            <div class="icon-box" style="background:var(--brand); color:#fff;"><x-icon name="money"/></div>
        </div>
        <div class="stat yellow">
            <div><div class="label">Total Orders</div><div class="value">{{ $totalOrders }}</div></div>
            <div class="icon-box" style="background:var(--orange); color:#fff;"><x-icon name="sales"/></div>
        </div>
        <div class="stat green">
            <div><div class="label">Average Sale</div><div class="value">₱{{ number_format($avgSale, 2) }}</div></div>
            <div class="icon-box" style="background:var(--green); color:#fff;"><x-icon name="check-circle"/></div>
        </div>
        <div class="stat pink">
            <div><div class="label">Refunds</div><div class="value">₱{{ number_format($totalRefunds, 2) }}</div></div>
            <div class="icon-box" style="background:var(--red); color:#fff;"><x-icon name="refund"/></div>
        </div>
    </div>

    <div class="grid-2" style="margin-bottom:20px;">
        @include('partials.sales-chart')

        <div class="card">
            <div class="card-head">
                <h2>Best Sellers</h2>
                <span class="sub" style="margin:0;">by quantity (7 days)</span>
            </div>
            @forelse ($bestSellers as $b)
                <div class="list-row">
                    <div class="meta" style="flex:1;">
                        <div class="n">{{ $b->product_name }} <span class="s" style="color:var(--muted);">· {{ $b->qty }} sold · ₱{{ number_format($b->revenue, 2) }}</span></div>
                        <div class="bar bar-brand" style="margin-top:6px;"><span style="width: {{ max(6, round(($b->qty / $maxQty) * 100)) }}%"></span></div>
                    </div>
                </div>
            @empty
                <p class="sub">No sales in this period.</p>
            @endforelse
        </div>
    </div>

    <div class="grid-2-eq">
        <div class="card">
            <div class="card-head"><h2>Cashier Performance</h2><span class="sub" style="margin:0;">7 days</span></div>
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>Cashier</th><th>Role</th><th class="num">Orders</th><th class="num">Sales</th></tr></thead>
                    <tbody>
                        @foreach ($cashiers as $c)
                            <tr>
                                <td>@if ($c->idLabel())<span class="badge badge-blue" style="white-space:nowrap;">{{ $c->idLabel() }}</span> @endif<b>{{ $c->name }}</b></td>
                                <td><span class="badge {{ $c->role === 'admin' ? 'badge-purple' : 'badge-blue' }}">{{ ucfirst($c->role) }}</span></td>
                                <td class="num">{{ $c->orders_count }}</td>
                                <td class="num">₱{{ number_format((float) $c->sales_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h2>Inventory Value</h2></div>
            <div class="kv grand" style="border:none; margin:0; padding:0;"><span>Total stock value</span><span>₱{{ number_format($inventoryValue, 2) }}</span></div>
            <p class="sub" style="margin-top:10px;">Calculated as price × current stock across all products.</p>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline btn-sm">Open Inventory</a>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script src="{{ asset('js/html2canvas.min.js') }}"></script>
<script src="{{ asset('js/jspdf.umd.min.js') }}"></script>
<script>
(function () {
    var btns = { png: document.getElementById('btn-png'), pdf: document.getElementById('btn-pdf'), print: document.getElementById('btn-print') };
    var labels = {};
    Object.keys(btns).forEach(function (k) { labels[k] = btns[k].innerHTML; });

    function reportDate() {
        var f = document.getElementById('report-from'), t = document.getElementById('report-to');
        var from = (f && f.value) ? f.value : new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Manila' });
        var to = (t && t.value) ? t.value : from;
        return from === to ? from : from + '_to_' + to;
    }

    function setBusy(on) {
        Object.keys(btns).forEach(function (k) {
            btns[k].disabled = on;
            btns[k].style.opacity = on ? '.6' : '';
        });
    }

    function capture() {
        var el = document.querySelector('.report-sheet');
        return html2canvas(el, {
            scale: 2,
            backgroundColor: '#ffffff',
            windowWidth: 1100,
            useCORS: true,
            onclone: function (doc) {
                var css = doc.createElement('style');
                css.textContent =
                    '.print-only{display:block!important}' +
                    '.print-signatures{display:flex!important;justify-content:space-between;gap:60px;margin-top:56px;font-size:11px}' +
                    '.print-signatures div{flex:1;text-align:center;line-height:1.5}' +
                    '.print-signatures b{display:block;border-bottom:1px solid #000;padding-bottom:4px}' +
                    '.print-signatures span{display:block;padding-top:4px;color:#555}' +
                    '.print-header{text-align:center;border-bottom:2px solid #000;padding-bottom:8px;margin-bottom:14px}' +
                    '.print-header .shop{font-size:18px;font-weight:800}' +
                    '.print-header .title{font-size:14px;font-weight:700;margin-top:2px}' +
                    '.print-header .meta{font-size:11px;color:#555;margin-top:2px}' +
                    '.report-sheet{padding:16px;background:#fff}' +
                    '.report-sheet .table-wrap{overflow:visible!important}' +
                    '.report-sheet .tbl td,.report-sheet .tbl th{white-space:normal!important;padding:6px 8px!important;font-size:11px!important}' +
                    '.report-sheet .tbl .cell-trunc{max-width:none!important}';
                doc.head.appendChild(css);
            }
        });
    }

    function run(kind, fn) {
        setBusy(true);
        btns[kind].textContent = 'Please wait...';
        capture().then(fn).catch(function (e) {
            console.error(e);
            if (kind === 'print') { window.print(); }
            else { alert('An error occurred while exporting. Please try again.'); }
        }).then(function () {
            setBusy(false);
            btns[kind].innerHTML = labels[kind];
        });
    }

    btns.png.addEventListener('click', function () {
        run('png', function (canvas) {
            canvas.toBlob(function (blob) {
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'Sales-Report-' + reportDate() + '.png';
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(function () { URL.revokeObjectURL(a.href); }, 10000);
            }, 'image/png');
        });
    });

    btns.pdf.addEventListener('click', function () {
        run('pdf', function (canvas) {
            var pdf = new window.jspdf.jsPDF({ orientation: 'l', unit: 'mm', format: 'a4' });
            var margin = 10, imgW = 297 - margin * 2, usableH = 210 - margin * 2;
            var pxPerMm = canvas.width / imgW;
            var sliceH = Math.floor(usableH * pxPerMm);
            var y = 0, page = 0;
            while (y < canvas.height) {
                var h = Math.min(sliceH, canvas.height - y);
                var c = document.createElement('canvas');
                c.width = canvas.width; c.height = h;
                var ctx = c.getContext('2d');
                ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                ctx.drawImage(canvas, 0, y, canvas.width, h, 0, 0, canvas.width, h);
                if (page > 0) pdf.addPage();
                pdf.addImage(c.toDataURL('image/jpeg', 0.92), 'JPEG', margin, margin, imgW, h / pxPerMm);
                y += h; page++;
            }
            pdf.save('Sales-Report-' + reportDate() + '.pdf');
        });
    });

    btns.print.addEventListener('click', function () {
        run('print', function (canvas) {
            var f = document.createElement('iframe');
            f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
            document.body.appendChild(f);
            var d = f.contentWindow.document;
            d.open();
            d.write('<html><head><style>@page{size:A4 landscape;margin:10mm}body{margin:0}img{width:100%;display:block}<\/style><\/head><body><img src="' + canvas.toDataURL('image/png') + '"><\/body><\/html>');
            d.close();
            var img = d.querySelector('img');
            var go = function () {
                f.contentWindow.focus();
                f.contentWindow.print();
                setTimeout(function () { f.remove(); }, 60000);
            };
            if (img.complete) go(); else img.onload = go;
        });
    });
})();
</script>
@endsection