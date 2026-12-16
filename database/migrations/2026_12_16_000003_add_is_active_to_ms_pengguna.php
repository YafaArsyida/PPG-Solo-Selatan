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
        if (!Schema::hasColumn('ms_pengguna', 'is_active')) {
            $after = Schema::hasColumn('ms_pengguna', 'ms_generus_id') ? ' AFTER ms_generus_id' : '';

            DB::statement(
                'ALTER TABLE ms_pengguna ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1' . $after
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('ms_pengguna', 'is_active')) {
            DB::statement('ALTER TABLE ms_pengguna DROP COLUMN is_active');
        }
    }
};
