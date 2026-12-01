<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->sharedData();

        return view('dashboard.index', $data);
    }

    public function sharedData(): array
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $validStatuses = ['completed', 'pending'];

        $todaySales = Order::whereIn('status', $validStatuses)->whereDate('created_at', $today)->sum('total');
        $yesterdaySales = Order::whereIn('status', $validStatuses)->whereDate('created_at', $yesterday)->sum('total');
        $todayOrders = Order::whereIn('status', $validStatuses)->whereDate('created_at', $today)->count();
        $yesterdayOrders = Order::whereIn('status', $validStatuses)->whereDate('created_at', $yesterday)->count();

        $totalProducts = Product::count();
        $lowStockItems = Product::where('stock', '<=', Product::LOW_STOCK_LIMIT)->count();

        $monthStart = Carbon::today()->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $rows = Order::whereIn('status', $validStatuses)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->selectRaw('DATE(created_at) as d, SUM(total) as sales, COUNT(*) as orders')
            ->groupBy('d')
            ->get()
            ->keyBy('d');

        $days = collect();
        for ($i = 0; $i < $monthStart->daysInMonth; $i++) {
            $date = $monthStart->copy()->addDays($i);
            $row = $rows->get($date->toDateString());
            $days->push([
                'date' => $date,
                'label' => $date->format('M j'),
                'weekday' => $date->format('D'),
                'sales' => (float) ($row->sales ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ]);
        }
        $maxSales = max($days->max('sales'), 1);
        $maxOrders = max($days->max('orders'), 1);

        $inventory = Product::orderBy('id')->get();

        $topProducts = Product::select('products.*')
            ->selectRaw('COALESCE(SUM(order_items.qty), 0) as sold_qty')
            ->leftJoin('order_items', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('orders', function ($join) {
                $join->on('orders.id', '=', 'order_items.order_id')
                    ->whereBetween('orders.created_at', [Carbon::today()->subDays(6)->startOfDay(), Carbon::today()->endOfDay()]);
            })
            ->groupBy('products.id')
            ->orderByDesc('sold_qty')
            ->take(5)
            ->get();

        $recentSales = \App\Models\OrderItem::with(['order.user'])
            ->whereHas('order', fn ($q) => $q->whereDate('created_at', $today))
            ->latest()
            ->take(5)
            ->get();

        $lowStock = Product::where('stock', '<=', Product::LOW_STOCK_LIMIT)->orderBy('stock')->get();
        $maxQty = max($topProducts->max('sold_qty') ?? 1, 1);

        return compact(
            'todaySales', 'yesterdaySales', 'todayOrders', 'yesterdayOrders',
            'totalProducts', 'lowStockItems', 'days', 'maxSales', 'maxOrders',
            'inventory', 'topProducts', 'recentSales', 'lowStock', 'maxQty'
        );
    }
}

