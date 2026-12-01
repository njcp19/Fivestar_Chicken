<?php

namespace App\Http\Controllers;

use App\Models\RawMaterial;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RawMaterialController extends Controller
{
    private function back()
    {
        return redirect()->route('inventory.index', ['tab' => 'raw']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:raw_materials,name',
            'unit' => ['required', Rule::in(RawMaterial::UNITS)],
            'stock' => 'nullable|numeric|min:0|max:1000000',
        ]);

        $material = RawMaterial::create([
            'name' => trim($data['name']),
            'unit' => $data['unit'],
            'stock' => $data['stock'] ?? 0,
        ]);
        Pos::log(null, 'product', 'Added raw material '.$material->name);

        return $this->back()->with('success', "Raw material \"{$material->name}\" added.");
    }

    public function stockIn(Request $request, RawMaterial $material)
    {
        $data = $request->validate(['qty' => 'required|numeric|min:0.01|max:1000000']);

        $material->increment('stock', $data['qty']);
        Pos::log(null, 'in_stock', 'Raw: '.$material->name.' (+'.RawMaterial::fmt($data['qty']).' '.$material->unit.')');

        return $this->back()->with('success', "Stock In: {$material->name} +".RawMaterial::fmt($data['qty'])." {$material->unit}.");
    }

    public function stockOut(Request $request, RawMaterial $material)
    {
        $data = $request->validate([
            'qty' => 'required|numeric|min:0.01|max:1000000',
            'reason' => 'nullable|string|max:100',
        ]);

        if ((float) $data['qty'] > (float) $material->stock) {
            return $this->back()->with('error', "Cannot remove ".RawMaterial::fmt($data['qty'])." {$material->unit} — {$material->name} only has {$material->qty()} {$material->unit}.");
        }

        $material->decrement('stock', $data['qty']);
        Pos::log(null, 'out_stock', 'Raw: '.$material->name.' (-'.RawMaterial::fmt($data['qty']).' '.$material->unit.')'.(filled($data['reason'] ?? null) ? ' — '.$data['reason'] : ''));

        return $this->back()->with('success', "Stock Out: {$material->name} -".RawMaterial::fmt($data['qty'])." {$material->unit}.");
    }

    public function destroy(RawMaterial $material)
    {
        $name = $material->name;
        $material->delete();
        Pos::log(null, 'product', 'Deleted raw material '.$name);

        return $this->back()->with('success', "Raw material \"{$name}\" deleted.");
    }
}
