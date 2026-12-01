<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** Stock at or below this number is automatically "Low Stock". */
    public const LOW_STOCK_LIMIT = 20;

    protected $fillable = [
        'name', 'category', 'price', 'stock', 'reorder_level', 'image', 'is_active', 'stock_no',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Automatic stock number: STK-0001, STK-0002, ...
        static::created(function (Product $product) {
            if (! $product->stock_no) {
                $product->forceFill(['stock_no' => static::makeStockNo($product->id)])->saveQuietly();
            }
        });
    }

    public static function makeStockNo(int $id): string
    {
        return 'STK-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    /** 'out' (0 or less), 'low' (1 to 20) or 'ok'. */
    public function stockStatus(): string
    {
        if ($this->stock <= 0) {
            return 'out';
        }

        return $this->stock <= self::LOW_STOCK_LIMIT ? 'low' : 'ok';
    }

    public function isLowStock(): bool
    {
        return $this->stock <= self::LOW_STOCK_LIMIT;
    }

    public function stockPercent(): int
    {
        return (int) min(100, round(($this->stock / (self::LOW_STOCK_LIMIT * 2)) * 100));
    }

    /** Low stock including out of stock (20 and below). */
    public function scopeLowStock($query)
    {
        return $query->where('stock', '<=', self::LOW_STOCK_LIMIT);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
