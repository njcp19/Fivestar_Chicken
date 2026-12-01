<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();

        if ($search = trim($request->input('q'))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('category', 'like', "%{$search}%"));
        }
        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        $products = $query->orderBy('name')->paginate(9)->withQueryString();

        $totalProducts = Product::count();
        $activeProducts = Product::where('is_active', true)->count();
        $outOfStock = Product::where('stock', '<=', 0)->count();
        $categories = Pos::categories();

        return view('products.index', compact('products', 'totalProducts', 'activeProducts', 'outOfStock', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request);
        }

        $product = Product::create($data);
        Pos::log(null, 'product', 'Added product '.$product->name);

        return back()->with('success', "Product \"{$product->name}\" created.");
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product->id);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $this->storeImage($request);
        }

        $stockDifference = (int) $data['stock'] - (int) $product->stock;
        $product->update($data);
        if ($stockDifference !== 0) {
            StockMovement::record(
                $product,
                $stockDifference > 0 ? 'in' : 'out',
                abs($stockDifference),
                'Edited in Products'
            );
        }
        Pos::log(null, 'product', 'Updated product '.$product->name);

        return back()->with('success', "Product \"{$product->name}\" updated.");
    }

    public function toggle(Request $request, Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);
        Pos::log(null, 'product', ($product->is_active ? 'Activated' : 'Deactivated').' product '.$product->name);

        return back()->with('success', "Product \"{$product->name}\" ".($product->is_active ? 'activated' : 'deactivated').'.');
    }

    public function destroy(Request $request, Product $product)
    {
        $name = $product->name;
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        $product->delete();
        Pos::log(null, 'product', 'Deleted product '.$name);

        return back()->with('success', "Product \"{$name}\" deleted.");
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $unique = $ignoreId ? ','.$ignoreId : '';

        return $request->validate([
            'name' => 'required|string|max:100',
            'category' => 'required|string|max:50',
            'price' => 'required|numeric|min:0|max:999999',
            'stock' => 'required|integer|min:0|max:999999',
            'reorder_level' => 'nullable|integer|min:0|max:999999',
            'image' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'is_active' => 'nullable|boolean',
        ]);
    }

    private function storeImage(Request $request): string
    {
        return $request->file('image')->store('products', 'public');
    }
}
