<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Who refunded / voided the order (the cashier who made the sale stays in user_id).
            $table->unsignedBigInteger('refunded_by')->nullable();
            $table->unsignedBigInteger('voided_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['refunded_by', 'voided_by']);
        });
    }
};
