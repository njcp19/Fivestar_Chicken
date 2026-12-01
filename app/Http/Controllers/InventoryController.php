<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Support\Pos;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->input('tab') === 'raw' ? 'raw' : 'products';
        $search = trim((string) $request->input('q'));
        $limit = Product::LOW_STOCK_LIMIT;

        $products = Product::query()
            ->when($search !== '' && $tab === 'products', fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('stock_no', 'like', "%{$search}%")
            ))
            ->orderBy('name')->get();

        $materials = RawMaterial::query()
            ->when($search !== '' && $tab === 'raw', fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('stock_no', 'like', "%{$search}%")
            ))
            ->orderBy('name')->get();

        $lowStock = Product::where('stock', '>', 0)->where('stock', '<=', $limit)->count();
        $outOfStock = Product::where('stock', '<=', 0)->count();
        $rawLow = RawMaterial::where('stock', '>', 0)->where('stock', '<=', $limit)->count();
        $rawOut = RawMaterial::where('stock', '<=', 0)->count();

        $canManage = (bool) $request->user()?->isAdmin();
        // Stock value is shop capital: only computed/sent to the view for admins.
        $stockValue = $canManage ? (Product::selectRaw('SUM(price * stock) as v')->value('v') ?? 0) : null;

        return view('inventory.index', compact(
            'tab', 'products', 'materials', 'lowStock', 'outOfStock', 'rawLow', 'rawOut',
            'stockValue', 'canManage', 'limit'
        ));
    }

    /** Stock In: add stock to a product. */
    public function restock(Request $request, Product $product)
    {
        $data = $request->validate(['qty' => 'required|integer|min:1|max:10000']);

        $product->increment('stock', $data['qty']);
        StockMovement::record($product, 'in', $data['qty'], 'Stock In');
        Pos::log(null, 'in_stock', $product->name.' (+'.$data['qty'].' pcs)');

        return back()->with('success', "Stock In: {$product->name} +{$data['qty']} pcs.");
    }

    /** Stock Out: remove stock from a product (damaged, expired, own use, ...). */
    public function stockOut(Request $request, Product $product)
    {
        $data = $request->validate([
            'qty' => 'required|integer|min:1|max:10000',
            'reason' => 'nullable|string|max:100',
        ]);

        if ($data['qty'] > $product->stock) {
            return back()->with('error', "Cannot remove {$data['qty']} pcs — {$product->name} only has {$product->stock} pcs.");
        }

        $product->decrement('stock', $data['qty']);
        StockMovement::record(
            $product,
            'out',
            $data['qty'],
            filled($data['reason'] ?? null) ? $data['reason'] : 'Stock Out'
        );
        Pos::log(null, 'out_stock', $product->name.' (-'.$data['qty'].' pcs)'.(filled($data['reason'] ?? null) ? ' — '.$data['reason'] : ''));

        return back()->with('success', "Stock Out: {$product->name} -{$data['qty']} pcs.");
    }
}
