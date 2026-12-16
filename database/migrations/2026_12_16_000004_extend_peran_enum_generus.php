<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $column = DB::selectOne(
            "SELECT COLUMN_TYPE
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'ms_pengguna'
               AND COLUMN_NAME = 'peran'"
        );

        if (!$column) {
            throw new RuntimeException('Kolom ms_pengguna.peran tidak ditemukan.');
        }

        if (stripos($column->COLUMN_TYPE, "'GENERUS'") !== false) {
            return;
        }

        DB::statement(
            "ALTER TABLE ms_pengguna
             MODIFY peran ENUM('SUPERADMIN','ADMIN','USER','GENERUS')
             CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
             DEFAULT 'ADMIN'"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $generusCount = DB::table('ms_pengguna')->where('peran', 'GENERUS')->count();

        if ($generusCount > 0) {
            throw new RuntimeException(
                'Tidak dapat menghapus nilai GENERUS dari enum peran: terdapat ' . $generusCount . ' akun GENERUS.'
            );
        }

        DB::statement(
            "ALTER TABLE ms_pengguna
             MODIFY peran ENUM('SUPERADMIN','ADMIN','USER')
             CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
             DEFAULT 'ADMIN'"
        );
    }
};
