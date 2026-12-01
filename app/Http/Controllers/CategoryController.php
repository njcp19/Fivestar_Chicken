<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\Pos;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validateWithBag('category', [
            'category_name' => ['required', 'string', 'max:50'],
        ]);

        $name = trim($data['category_name']);

        if (Category::whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
            return back()
                ->withErrors(['category_name' => 'That category already exists.'], 'category')
                ->withInput();
        }

        Category::create(['name' => $name]);
        Pos::log(null, 'product', 'Added category '.$name);

        return back()->with('success', "Category \"{$name}\" added.");
    }

    public function destroy(Category $category)
    {
        if (Product::where('category', $category->name)->exists()) {
            return back()->with('error', "Can't delete \"{$category->name}\" because some products still use it.");
        }

        $name = $category->name;
        $category->delete();
        Pos::log(null, 'product', 'Deleted category '.$name);

        return back()->with('success', "Category \"{$name}\" deleted.");
    }
}
