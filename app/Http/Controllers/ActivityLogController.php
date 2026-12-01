<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with('user')->latest();

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }
        if ($search = trim($request->input('q'))) {
            $query->where('details', 'like', "%{$search}%");
        }

        $logs = $query->paginate(15)->withQueryString();
        $types = [
            'sale' => 'Sale', 'refund' => 'Refund', 'void' => 'Void',
            'in_stock' => 'In Stock', 'out_stock' => 'Out Stock',
            'product' => 'Product', 'auth' => 'Auth', 'settings' => 'Settings',
        ];

        return view('logs.index', compact('logs', 'types'));
    }
}
