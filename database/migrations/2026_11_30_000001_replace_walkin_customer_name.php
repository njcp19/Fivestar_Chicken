<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('orders')->where('customer_name', 'Walk-in')->update(['customer_name' => '-']);
    }

    public function down(): void
    {
        // intentionally empty
    }
};
