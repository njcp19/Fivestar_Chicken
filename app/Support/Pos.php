<?php

namespace App\Support;

class Pos
{
    public static function peso($amount): string
    {
        return '₱'.number_format((float) $amount, 2);
    }

    public static function categories(): array
    {
        return \App\Models\Category::orderBy('name')->pluck('name')->all();
    }

    public static function paymentMethods(): array
    {
        return ['cash' => 'Cash', 'gcash' => 'GCash', 'card' => 'Card'];
    }

    public static function statuses(): array
    {
        return ['completed' => 'Completed', 'pending' => 'Pending', 'refunded' => 'Refunded', 'voided' => 'Voided'];
    }

    public static function log(?int $userId, string $type, string $details): void
    {
        $userId ??= auth()->id();

        \App\Models\ActivityLog::create([
            'user_id' => $userId,
            'type' => $type,
            'details' => $details,
        ]);
    }
}
