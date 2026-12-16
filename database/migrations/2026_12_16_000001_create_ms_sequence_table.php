<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('ms_sequence')) {
            DB::statement("
                CREATE TABLE ms_sequence (
                    ms_sequence_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(50) NOT NULL,
                    value BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    created_at TIMESTAMP NULL DEFAULT NULL,
                    updated_at TIMESTAMP NULL DEFAULT NULL,
                    UNIQUE KEY ms_sequence_name_unique (name)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        $max = 0;

        if (Schema::hasColumn('ms_pengguna', 'username')) {
            $row = DB::selectOne(
                "SELECT MAX(CAST(SUBSTRING(username, 4) AS UNSIGNED)) AS max_value
                 FROM ms_pengguna
                 WHERE username REGEXP '^GNR[0-9]+$'"
            );

            $max = (int) ($row->max_value ?? 0);
        }

        $existing = DB::table('ms_sequence')->where('name', 'generus_username')->first();

        if (!$existing) {
            DB::table('ms_sequence')->insert([
                'name' => 'generus_username',
                'value' => $max,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } elseif ($max > (int) $existing->value) {
            DB::table('ms_sequence')
                ->where('name', 'generus_username')
                ->update(['value' => $max, 'updated_at' => now()]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ms_sequence');
    }
};
