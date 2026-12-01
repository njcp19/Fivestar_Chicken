<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = ['product_id', 'user_id', 'type', 'qty', 'reason'];

    public static function record(Product $product, string $type, int $qty, ?string $reason = null): void
    {
        if ($qty <= 0) {
            return;
        }

        static::create([
            'product_id' => $product->id,
            'user_id' => auth()->id(),
            'type' => $type,
            'qty' => $qty,
            'reason' => $reason,
        ]);
    }
}
