<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_code', 'txn_code', 'user_id', 'customer_name', 'payment_method',
        'ref_no', 'subtotal', 'discount', 'tax', 'total', 'status', 'terminal',
        'refunded_by', 'voided_by',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function refundedBy()
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function voidedBy()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /** Lines like "Processed by: Juan (Cashier)" and, if applicable, "Voided by: Maria (Cashier)". */
    public function actorLines(): array
    {
        $lines = ['Processed by: '.($this->user ? $this->user->nameWithRole() : '—')];

        if ($this->status === 'refunded') {
            $lines[] = 'Refunded by: '.($this->refundedBy ? $this->refundedBy->nameWithRole() : '—');
        } elseif ($this->status === 'voided') {
            $lines[] = 'Voided by: '.($this->voidedBy ? $this->voidedBy->nameWithRole() : '—');
        }

        return $lines;
    }

    public function refLabel(): ?string
    {
        return match ($this->payment_method) {
            'gcash' => 'GCash Reference No.',
            'card' => 'Card Transaction No.',
            default => null,
        };
    }

    public function itemsSummary(): string
    {
        return $this->items->map(fn ($i) => $i->product_name.' × '.$i->qty)->implode(', ');
    }

    public function firstItem(): ?OrderItem
    {
        return $this->items->first();
    }
}
