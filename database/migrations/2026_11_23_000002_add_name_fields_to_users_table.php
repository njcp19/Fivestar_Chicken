<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('birthday')->nullable();
            $table->string('address')->nullable();
        });

        // Split the existing full names: last word = last name, the rest = first name.
        foreach (DB::table('users')->get() as $u) {
            $bits = preg_split('/\s+/', trim((string) $u->name));
            $last = count($bits) > 1 ? array_pop($bits) : null;
            DB::table('users')->where('id', $u->id)->update([
                'first_name' => implode(' ', $bits),
                'last_name' => $last,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'middle_name', 'last_name', 'birthday', 'address']);
        });
    }
};
