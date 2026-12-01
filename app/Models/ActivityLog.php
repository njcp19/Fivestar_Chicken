<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'type', 'details'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Subtext shown under an action, e.g. "Voided by: Maria Santos (Cashier)". */
    public function actorLine(): string
    {
        $verb = match ($this->type) {
            'sale' => 'Processed by',
            'refund' => 'Refunded by',
            'void' => 'Voided by',
            'in_stock' => 'Restocked by',
            'out_stock' => 'Stock out by',
            'product' => 'Updated by',
            default => 'Done by',
        };

        return $verb.': '.($this->user ? $this->user->nameWithRole() : 'System');
    }
}
