<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['items', 'user', 'refundedBy', 'voidedBy'])->latest();

        if ($search = trim($request->input('q'))) {
            $term = str_replace(['#', 'ORD-', 'TXN-', 'ord-', 'txn-'], '', $search);
            $query->where(fn ($w) => $w
                ->where('order_code', 'like', "%{$term}%")
                ->orWhere('txn_code', 'like', "%{$term}%")
                ->orWhere('ref_no', 'like', "%{$search}%"));
        }
        if ($payment = $request->input('payment')) {
            $query->where('payment_method', $payment);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $range = $request->input('range', 'all');
        $since = match ($range) {
            'today' => Carbon::today(),
            '7d' => Carbon::today()->subDays(6),
            '30d' => Carbon::today()->subDays(29),
            default => null,
        };
        if ($since) {
            $query->where('created_at', '>=', $since->startOfDay());
        }

        $orders = $query->paginate(10)->withQueryString();

        $all = Order::query();
        $totalTransactions = (clone $all)->count();
        $totalAmount = (clone $all)->whereIn('status', ['completed', 'pending'])->sum('total');
        $pendingTransactions = (clone $all)->where('status', 'pending')->count();
        $refundedVoided = (clone $all)->whereIn('status', ['refunded', 'voided'])->count();

        $paymentCards = [];
        foreach (Pos::paymentMethods() as $key => $label) {
            $paymentCards[$key] = [
                'label' => $label,
                'count' => (clone $all)->where('payment_method', $key)->count(),
                'total' => (clone $all)->where('payment_method', $key)->whereIn('status', ['completed', 'pending'])->sum('total'),
            ];
        }

        $selected = null;
        if ($id = $request->input('order')) {
            $selected = Order::with('items.product')->find($id);
        }
        if (! $selected && $orders->count()) {
            $selected = $orders->first();
        }
        if ($selected) {
            $selected->load('items.product', 'user', 'refundedBy', 'voidedBy');
        }

        return view('transactions.index', compact(
            'orders', 'totalTransactions', 'totalAmount', 'pendingTransactions',
            'refundedVoided', 'paymentCards', 'selected'
        ));
    }

    public function refund(Request $request, Order $order)
    {
        abort_if($request->user()->isAdmin(), 403, 'Refunds are handled by the cashier.');

        if ($order->status === 'refunded') {
            return back()->with('error', 'Order is already refunded.');
        }
        if ($order->status === 'voided') {
            return back()->with('error', 'Voided orders cannot be refunded.');
        }

        foreach ($order->items as $item) {
            if ($item->product_id) {
                \App\Models\Product::where('id', $item->product_id)->increment('stock', $item->qty);
            }
        }

        $order->update(['status' => 'refunded', 'refunded_by' => $request->user()->id]);
        Pos::log(null, 'refund', Pos::peso($order->total).' (#'.$order->order_code.')');

        return back()->with('success', "Order #{$order->txn_code} refunded and stock restored.");
    }

    public function void(Request $request, Order $order)
    {
        abort_if($request->user()->isAdmin(), 403, 'Voids are handled by the cashier.');

        if (! in_array($order->status, ['pending', 'completed'])) {
            return back()->with('error', 'Only pending or completed orders can be voided.');
        }

        foreach ($order->items as $item) {
            if ($item->product_id) {
                \App\Models\Product::where('id', $item->product_id)->increment('stock', $item->qty);
            }
        }

        $order->update(['status' => 'voided', 'voided_by' => $request->user()->id]);
        Pos::log(null, 'void', Pos::peso($order->total).' (#'.$order->order_code.')');

        return back()->with('success', "Order #{$order->txn_code} voided and stock restored.");
    }
}