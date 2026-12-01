<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        [$from, $to] = $this->resolveRange($request);

        // Cashiers are always locked to their own sales. Admins see everyone, or one cashier via ?cashier=ID.
        $cashierList = $isAdmin ? User::orderBy('name')->get(['id', 'name', 'cashier_id']) : collect();
        $cashierId = $isAdmin ? ($request->filled('cashier') ? (int) $request->input('cashier') : null) : $user->id;
        $scopeName = $cashierId ? User::find($cashierId)?->name : null;
        if ($cashierId && ! $scopeName) {
            $cashierId = null;
        }

        $daily = $this->dailyData($from, $to, $cashierId);

        if (! $isAdmin) {
            // No weekly totals, cashier comparison, best sellers or inventory value for cashiers.
            return view('reports.index', compact('from', 'to', 'daily', 'isAdmin', 'cashierId', 'scopeName', 'cashierList'));
        }

        $weekFrom = Carbon::today()->subDays(6);
        $weekTo = Carbon::today();

        $days = collect();
        for ($i = 0; $i >= 0; $i--) {
            $month = Carbon::today()->startOfMonth()->subMonths($i);
            $q = Order::whereIn('status', ['completed', 'pending'])
                ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()]);
            $days->push([
                'date' => $month,
                'label' => $month->format('F'),
                'weekday' => $month->format('Y'),
                'sales' => (float) (clone $q)->sum('total'),
                'orders' => (clone $q)->count(),
            ]);
        }
        $maxSales = max($days->max('sales'), 1);

        $totalSales = Order::whereIn('status', ['completed', 'pending'])->whereBetween('created_at', [$weekFrom->startOfDay(), $weekTo->endOfDay()])->sum('total');
        $totalOrders = Order::whereIn('status', ['completed', 'pending'])->whereBetween('created_at', [$weekFrom->startOfDay(), $weekTo->endOfDay()])->count();
        $avgSale = $totalOrders > 0 ? $totalSales / $totalOrders : 0;
        $totalRefunds = Order::where('status', 'refunded')->whereBetween('created_at', [$weekFrom->startOfDay(), $weekTo->endOfDay()])->sum('total');

        $bestSellers = OrderItem::select('order_items.product_name')
            ->selectRaw('SUM(order_items.qty) as qty, SUM(order_items.total) as revenue')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['completed', 'pending'])
            ->whereBetween('orders.created_at', [$weekFrom->startOfDay(), $weekTo->endOfDay()])
            ->groupBy('order_items.product_name')
            ->orderByDesc('qty')
            ->take(8)
            ->get();
        $maxQty = max($bestSellers->max('qty') ?? 1, 1);

        $cashiers = \App\Models\User::select('users.id', 'users.name', 'users.role', 'users.cashier_id')
            ->selectRaw('COUNT(orders.id) as orders_count, COALESCE(SUM(orders.total), 0) as sales_total')
            ->leftJoin('orders', function ($join) use ($weekFrom, $weekTo) {
                $join->on('orders.user_id', '=', 'users.id')
                    ->whereIn('orders.status', ['completed', 'pending'])
                    ->whereBetween('orders.created_at', [$weekFrom->startOfDay(), $weekTo->endOfDay()]);
            })
            ->groupBy('users.id', 'users.name', 'users.role', 'users.cashier_id')
            ->orderByDesc('sales_total')
            ->get();

        $inventoryValue = Product::selectRaw('SUM(price * stock) as v')->value('v') ?? 0;

        return view('reports.index', compact(
            'days', 'maxSales', 'totalSales', 'totalOrders', 'avgSale',
            'totalRefunds', 'bestSellers', 'maxQty', 'cashiers', 'inventoryValue',
            'from', 'to', 'daily', 'isAdmin', 'cashierId', 'scopeName', 'cashierList'
        ));
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->resolveRange($request);
        $d = $this->dailyData($from, $to);
        $single = $from->isSameDay($to);
        $filename = ($single ? 'daily-report-'.$from->format('Y-m-d') : 'sales-report-'.$from->format('Y-m-d').'_to_'.$to->format('Y-m-d')).'.csv';

        return response()->streamDownload(function () use ($from, $to, $single, $d) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [Setting::get('shop_name', 'Five Star Chicken Shop').' - '.($single ? 'Daily Sales Report' : 'Sales Report')]);
            fputcsv($out, [$single ? 'Date' : 'Period', $single ? $from->format('l, F j, Y') : $from->format('F j, Y').' to '.$to->format('F j, Y')]);
            fputcsv($out, ['Generated', Carbon::now()->format('M j, Y g:i A').' by '.(auth()->user()->name ?? '—')]);
            fputcsv($out, []);

            fputcsv($out, ['SUMMARY']);
            fputcsv($out, ['Gross Sales (completed + pending)', number_format($d['grossSales'], 2, '.', '')]);
            fputcsv($out, ['Orders', $d['orderCount']]);
            fputcsv($out, ['Average Sale', number_format($d['avgSale'], 2, '.', '')]);
            fputcsv($out, ['Refunded', $d['refundedCount'], number_format($d['refundedTotal'], 2, '.', '')]);
            fputcsv($out, ['Voided', $d['voidedCount'], number_format($d['voidedTotal'], 2, '.', '')]);
            fputcsv($out, []);

            fputcsv($out, ['PAYMENT METHODS']);
            fputcsv($out, ['Method', 'Transactions', 'Total']);
            foreach ($d['payments'] as $p) {
                fputcsv($out, [$p['label'], $p['count'], number_format($p['total'], 2, '.', '')]);
            }
            fputcsv($out, []);

            fputcsv($out, ['ITEMS SOLD']);
            fputcsv($out, ['Product', 'Qty', 'Revenue']);
            foreach ($d['itemsSold'] as $i) {
                fputcsv($out, [$i['name'], $i['qty'], number_format($i['revenue'], 2, '.', '')]);
            }
            fputcsv($out, []);

            fputcsv($out, ['TRANSACTIONS']);
            fputcsv($out, ['TXN ID', 'Order ID', $single ? 'Time' : 'Date & Time', 'Customer', 'Items', 'Total', 'Payment', 'Ref No.', 'Cashier', 'Status']);
            foreach ($d['orders'] as $o) {
                fputcsv($out, [
                    '#'.$o->txn_code, '#'.$o->order_code, $o->created_at->format($single ? 'g:i A' : 'M j, Y g:i A'),
                    $o->customer_name, $o->itemsSummary(), number_format((float) $o->total, 2, '.', ''),
                    ucfirst($o->payment_method), $o->ref_no ?: '—', ($o->user ? $o->user->name.($o->user->idLabel() ? ' ('.$o->user->idLabel().')' : '') : '—'), ucfirst($o->status),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Custom date range: ?from=YYYY-MM-DD&to=YYYY-MM-DD.
     * (The old single-day ?date=... still works.) Defaults to today; never goes into the future.
     */
    private function resolveRange(Request $request): array
    {
        $parse = function (?string $value, Carbon $fallback): Carbon {
            try {
                return filled($value) ? Carbon::parse($value)->startOfDay() : $fallback->copy();
            } catch (\Throwable) {
                return $fallback->copy();
            }
        };

        $today = Carbon::today();
        $from = $parse($request->input('from', $request->input('date')), $today);
        $to = $parse($request->input('to', $request->input('from', $request->input('date'))), $from);

        if ($from->isFuture()) {
            $from = $today->copy();
        }
        if ($to->isFuture()) {
            $to = $today->copy();
        }
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->startOfDay(), $to->startOfDay()];
    }

    private function dailyData(Carbon $from, Carbon $to, ?int $userId = null): array
    {
        $orders = Order::with(['items', 'user'])
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderBy('created_at')
            ->get();

        $valid = $orders->whereIn('status', ['completed', 'pending']);
        $refunded = $orders->where('status', 'refunded');
        $voided = $orders->where('status', 'voided');

        $grossSales = (float) $valid->sum('total');
        $orderCount = $valid->count();

        $payments = [];
        foreach (Pos::paymentMethods() as $key => $label) {
            $group = $valid->where('payment_method', $key);
            $payments[$key] = ['label' => $label, 'count' => $group->count(), 'total' => (float) $group->sum('total')];
        }

        $itemsSold = $valid->flatMap->items
            ->groupBy('product_name')
            ->map(fn ($rows, $name) => [
                'name' => $name,
                'qty' => (int) $rows->sum('qty'),
                'revenue' => (float) $rows->sum('total'),
            ])
            ->sortByDesc('qty')
            ->values();

        return [
            'orders' => $orders,
            'grossSales' => $grossSales,
            'orderCount' => $orderCount,
            'avgSale' => $orderCount > 0 ? $grossSales / $orderCount : 0,
            'refundedCount' => $refunded->count(),
            'refundedTotal' => (float) $refunded->sum('total'),
            'voidedCount' => $voided->count(),
            'voidedTotal' => (float) $voided->sum('total'),
            'payments' => $payments,
            'itemsSold' => $itemsSold,
            'itemsQty' => (int) $itemsSold->sum('qty'),
        ];
    }
}
