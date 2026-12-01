<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_materials', function (Blueprint $table) {
            $table->id();
            $table->string('stock_no', 20)->nullable()->unique();
            $table->string('name');
            $table->string('unit', 10)->default('pcs');
            $table->decimal('stock', 10, 2)->default(0);
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            ['Raw Chicken', 'kg'],
            ['Cooking Oil', 'L'],
            ['Rice', 'kg'],
            ['Sauce', 'L'],
        ];
        foreach ($defaults as $i => [$name, $unit]) {
            DB::table('raw_materials')->insert([
                'stock_no' => 'RM-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'name' => $name,
                'unit' => $unit,
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_materials');
    }
};
