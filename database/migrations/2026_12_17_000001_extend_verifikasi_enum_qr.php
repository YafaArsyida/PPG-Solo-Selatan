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
               AND TABLE_NAME = 'presensi_kegiatan_generus'
               AND COLUMN_NAME = 'verifikasi'"
        );

        if (! $column) {
            throw new RuntimeException('Kolom presensi_kegiatan_generus.verifikasi tidak ditemukan.');
        }

        if (stripos($column->COLUMN_TYPE, "'qr'") !== false) {
            return;
        }

        DB::statement(
            "ALTER TABLE presensi_kegiatan_generus
             MODIFY verifikasi ENUM('manual','kartu','qr')
             CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
             DEFAULT 'manual'"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $qrCount = DB::table('presensi_kegiatan_generus')
            ->where('verifikasi', 'qr')
            ->count();

        if ($qrCount > 0) {
            throw new RuntimeException(
                'Tidak dapat menghapus nilai qr dari enum verifikasi: terdapat '.$qrCount.' presensi QR.'
            );
        }

        DB::statement(
            "ALTER TABLE presensi_kegiatan_generus
             MODIFY verifikasi ENUM('manual','kartu')
             CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
             DEFAULT 'manual'"
        );
    }
};
