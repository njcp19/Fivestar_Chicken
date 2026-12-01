<?php

use App\Models\RawMaterial;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The old generic placeholder; only removed if nobody has used it.
        DB::table('raw_materials')->where('name', 'Sauce')->where('stock', '<=', 0)->delete();

        $now = now();
        foreach (RawMaterial::DEFAULTS as [$name, $unit]) {
            if (DB::table('raw_materials')->where('name', $name)->exists()) {
                continue;
            }
            $id = DB::table('raw_materials')->insertGetId([
                'name' => $name,
                'unit' => $unit,
                'stock' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('raw_materials')->where('id', $id)->update([
                'stock_no' => 'RM-'.str_pad((string) $id, 4, '0', STR_PAD_LEFT),
            ]);
        }
    }

    public function down(): void
    {
        // Intentionally left as is: stock records may already exist.
    }
};
