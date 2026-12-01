<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Pos;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'shop_name' => Setting::get('shop_name', 'Five Star Chicken Shop'),
            'currency' => Setting::get('currency', 'PHP ₱'),
            'tax_percent' => Setting::get('tax_percent', '0'),
            'low_stock_alerts' => Setting::get('low_stock_alerts', '1') === '1',
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'shop_name' => 'required|string|max:100',
            'currency' => 'required|string|max:10',
            'tax_percent' => 'required|numeric|min:0|max:100',
            'low_stock_alerts' => 'nullable|boolean',
        ]);

        foreach ($data as $key => $value) {
            if ($key === 'low_stock_alerts') {
                $value = $request->boolean('low_stock_alerts') ? '1' : '0';
            }
            Setting::set($key, (string) $value);
        }

        Pos::log(null, 'settings', 'Updated shop settings');

        return back()->with('success', 'Settings saved successfully.');
    }
}
