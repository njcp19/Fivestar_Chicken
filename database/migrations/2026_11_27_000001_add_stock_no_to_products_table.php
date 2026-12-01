<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('stock_no', 20)->nullable()->unique();
        });

        // Give every existing product a stock number (STK-0001, STK-0002, ...).
        foreach (DB::table('products')->whereNull('stock_no')->orderBy('id')->get(['id']) as $row) {
            DB::table('products')->where('id', $row->id)->update([
                'stock_no' => 'STK-'.str_pad((string) $row->id, 4, '0', STR_PAD_LEFT),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('stock_no');
        });
    }
};
