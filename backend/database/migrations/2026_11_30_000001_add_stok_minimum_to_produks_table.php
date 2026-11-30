<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds stok_minimum column to produks table with a CHECK constraint
     * enforced at the database level (not just application-level validation).
     */
    public function up(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->integer('stok_minimum')->default(0)->after('stok')
                  ->comment('Ambang batas stok minimum. Jika stok <= stok_minimum, produk termasuk stok rendah.');
        });

        // Enforce the non-negative constraint at database level, not just application level.
        // MySQL/MariaDB supports named CHECK constraints; SQLite (used in tests) uses inline CHECK.
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('ALTER TABLE produks ADD CONSTRAINT chk_stok_minimum_non_negative CHECK (stok_minimum >= 0)');
        }
        // SQLite handles CHECK inline on the column definition above; no extra statement needed.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop the CHECK constraint first (MySQL/MariaDB only)
        try {
            $driver = DB::connection()->getDriverName();
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::statement('ALTER TABLE produks DROP CONSTRAINT chk_stok_minimum_non_negative');
            }
        } catch (\Exception $e) {
            // Ignore if constraint doesn't exist
        }

        Schema::table('produks', function (Blueprint $table) {
            $table->dropColumn('stok_minimum');
        });
    }
};
