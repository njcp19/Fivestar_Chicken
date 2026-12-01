<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RawMaterial extends Model
{
    public const UNITS = ['kg', 'g', 'L', 'mL', 'pcs', 'pack', 'box', 'sack', 'bottle', 'tray', 'roll', 'can'];

    /** Starter inventory: [name, unit]. Used by the refresh migration. */
    public const DEFAULTS = [
        // Ingredients
        ['Raw Chicken', 'kg'],
        ['Cooking Oil', 'L'],
        ['Rice', 'kg'],
        ['Chili Oil', 'bottle'],
        ['Flour / Breading Mix', 'kg'],
        ['Salt', 'kg'],
        ['Pepper', 'pack'],
        // Condiments
        ['Ketchup', 'bottle'],
        ['Mayonnaise', 'bottle'],
        ['Soy Sauce', 'bottle'],
        ['Vinegar', 'bottle'],
        ['Hot Sauce', 'bottle'],
        ['Gravy Mix', 'pack'],
        // Packaging & disposables
        ['Disposable Cups', 'pack'],
        ['Cup Lids', 'pack'],
        ['Paper Plates', 'pack'],
        ['Plastic Spoons', 'pack'],
        ['Plastic Forks', 'pack'],
        ['Paper Bags', 'pack'],
        ['Food Boxes', 'box'],
        ['Tissue / Napkins', 'pack'],
        ['Plastic Gloves', 'box'],
    ];

    protected $fillable = ['stock_no', 'name', 'unit', 'stock'];

    protected $casts = ['stock' => 'decimal:2'];

    protected static function booted(): void
    {
        static::created(function (RawMaterial $m) {
            if (! $m->stock_no) {
                $m->forceFill(['stock_no' => 'RM-'.str_pad((string) $m->id, 4, '0', STR_PAD_LEFT)])->saveQuietly();
            }
        });
    }

    /** 'out' (0 or less), 'low' (up to 20) or 'ok' — same rule as products. */
    public function stockStatus(): string
    {
        if ((float) $this->stock <= 0) {
            return 'out';
        }

        return (float) $this->stock <= Product::LOW_STOCK_LIMIT ? 'low' : 'ok';
    }

    public function stockPercent(): int
    {
        return (int) min(100, round(((float) $this->stock / (Product::LOW_STOCK_LIMIT * 2)) * 100));
    }

    public static function fmt($qty): string
    {
        $s = rtrim(rtrim(number_format((float) $qty, 2, '.', ''), '0'), '.');

        return $s === '' ? '0' : $s;
    }

    public function qty(): string
    {
        return static::fmt($this->stock);
    }
}
