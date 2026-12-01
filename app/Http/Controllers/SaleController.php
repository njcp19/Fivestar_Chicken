<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();

        $data = app(DashboardController::class)->sharedData();

        $totalSoldProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', ['completed', 'pending'])
            ->whereDate('orders.created_at', $today)
            ->sum('order_items.qty');

        $recentTransactions = ActivityLog::with('user')->latest()->take(5)->get();
        $lowStock = Product::where('stock', '<=', Product::LOW_STOCK_LIMIT)->orderBy('stock')->get();

        return view('sale.index', array_merge($data, [
            'totalSoldProducts' => $totalSoldProducts,
            'recentTransactions' => $recentTransactions,
            'lowStock' => $lowStock,
        ]));
    }

    public function pos()
    {
        $products = Product::active()->orderBy('name')->get();

        return view('sale.pos', compact('products'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.qty' => 'required|integer|min:1|max:999',
            'customer_name' => 'nullable|string|max:100',
            'payment_method' => 'required|in:cash,gcash,card',
            // GCash: Reference No. (from the customer's GCash receipt). Card: Transaction No. (from the terminal slip).
            'ref_no' => ['nullable', 'string', 'max:50', 'required_if:payment_method,gcash,card'],
            'discount' => 'nullable|numeric|min:0|max:100',
        ], [
            'ref_no.required_if' => 'Please enter the GCash Reference No. or Card Transaction No.',
        ]);

        $method = $validated['payment_method'];
        $refNo = $method === 'cash' ? null : trim((string) ($validated['ref_no'] ?? ''));

        $discountPercent = (float) ($validated['discount'] ?? 0);
        $customer = trim((string) $request->input('customer_name')) ?: '-';

        try {
            $order = DB::transaction(function () use ($validated, $discountPercent, $customer, $request, $method, $refNo) {
                $subtotal = 0;
                $lines = [];

                foreach ($validated['items'] as $line) {
                    $product = Product::where('id', $line['product_id'])->lockForUpdate()->first();

                    if (! $product || ! $product->is_active) {
                        throw new \RuntimeException('Product not found or inactive.');
                    }
                    if ($product->stock < $line['qty']) {
                        throw new \RuntimeException("Insufficient stock for {$product->name} (available: {$product->stock}).");
                    }

                    $lineTotal = $product->price * $line['qty'];
                    $subtotal += $lineTotal;
                    $lines[] = ['product' => $product, 'qty' => $line['qty'], 'total' => $lineTotal];
                }

                $discount = round($subtotal * $discountPercent / 100, 2);
                $tax = 0;
                $total = round($subtotal - $discount + $tax, 2);

                $count = ((int) Order::max('id')) + 1;
                $order = Order::create([
                    'order_code' => 'ORD-'.str_pad((string) $count, 5, '0', STR_PAD_LEFT),
                    'txn_code' => 'TXN-'.str_pad((string) $count, 5, '0', STR_PAD_LEFT),
                    'user_id' => $request->user()->id,
                    'customer_name' => $customer,
                    'payment_method' => $method,
                    'ref_no' => $refNo ?? 'CASH-'.str_pad((string) $count, 5, '0', STR_PAD_LEFT),
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'tax' => $tax,
                    'total' => $total,
                    'status' => 'completed',
                    'terminal' => 'POS Terminal #01',
                ]);

                foreach ($lines as $line) {
                    $order->items()->create([
                        'product_id' => $line['product']->id,
                        'product_name' => $line['product']->name,
                        'qty' => $line['qty'],
                        'unit_price' => $line['product']->price,
                        'total' => $line['total'],
                    ]);

                    $line['product']->decrement('stock', $line['qty']);

                    if ($line['product']->fresh()->stock <= 0) {
                        Pos::log(null, 'out_stock', $line['product']->name.' (0 pcs)');
                    }
                }

                Pos::log(null, 'sale', Pos::peso($total).' (#'.$order->order_code.')');

                return $order;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sale.pos')->with('success', 'Sale completed successfully.');
    }
}
