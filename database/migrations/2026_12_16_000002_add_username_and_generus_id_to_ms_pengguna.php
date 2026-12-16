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
        if (!Schema::hasColumn('ms_pengguna', 'username')) {
            DB::statement('ALTER TABLE ms_pengguna ADD COLUMN username VARCHAR(50) NULL AFTER nama');
        }

        if (!$this->indexExists('ms_pengguna', 'ms_pengguna_username_unique')) {
            DB::statement('ALTER TABLE ms_pengguna ADD UNIQUE INDEX ms_pengguna_username_unique (username)');
        }

        if (!Schema::hasColumn('ms_pengguna', 'ms_generus_id')) {
            DB::statement('ALTER TABLE ms_pengguna ADD COLUMN ms_generus_id BIGINT UNSIGNED NULL AFTER peran');
        }

        if (!$this->indexExists('ms_pengguna', 'ms_pengguna_ms_generus_id_unique')) {
            DB::statement('ALTER TABLE ms_pengguna ADD UNIQUE INDEX ms_pengguna_ms_generus_id_unique (ms_generus_id)');
        }

        if (!$this->foreignKeyExists('ms_pengguna', 'ms_pengguna_ms_generus_id_fk')) {
            if (!Schema::hasTable('ms_generus')) {
                throw new RuntimeException('Tabel ms_generus tidak ditemukan; foreign key tidak dapat dibuat.');
            }

            DB::statement('
                ALTER TABLE ms_pengguna
                ADD CONSTRAINT ms_pengguna_ms_generus_id_fk
                FOREIGN KEY (ms_generus_id)
                REFERENCES ms_generus(ms_generus_id)
                ON DELETE SET NULL
                ON UPDATE CASCADE
            ');
        }

        $emailColumn = DB::selectOne(
            "SELECT IS_NULLABLE
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'ms_pengguna'
               AND COLUMN_NAME = 'email'"
        );

        if ($emailColumn && $emailColumn->IS_NULLABLE === 'NO') {
            DB::statement('ALTER TABLE ms_pengguna MODIFY email VARCHAR(255) NULL');
        }

        $this->syncUsernameSequence();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $nullEmails = DB::table('ms_pengguna')->whereNull('email')->count();

        if ($nullEmails > 0) {
            throw new RuntimeException(
                'Tidak dapat mengembalikan email menjadi NOT NULL: terdapat ' . $nullEmails . ' baris dengan email NULL.'
            );
        }

        if ($this->foreignKeyExists('ms_pengguna', 'ms_pengguna_ms_generus_id_fk')) {
            DB::statement('ALTER TABLE ms_pengguna DROP FOREIGN KEY ms_pengguna_ms_generus_id_fk');
        }

        if ($this->indexExists('ms_pengguna', 'ms_pengguna_ms_generus_id_unique')) {
            DB::statement('ALTER TABLE ms_pengguna DROP INDEX ms_pengguna_ms_generus_id_unique');
        }

        if ($this->indexExists('ms_pengguna', 'ms_pengguna_username_unique')) {
            DB::statement('ALTER TABLE ms_pengguna DROP INDEX ms_pengguna_username_unique');
        }

        if (Schema::hasColumn('ms_pengguna', 'ms_generus_id')) {
            DB::statement('ALTER TABLE ms_pengguna DROP COLUMN ms_generus_id');
        }

        if (Schema::hasColumn('ms_pengguna', 'username')) {
            DB::statement('ALTER TABLE ms_pengguna DROP COLUMN username');
        }

        DB::statement('ALTER TABLE ms_pengguna MODIFY email VARCHAR(255) NOT NULL');
    }

    private function indexExists(string $table, string $index): bool
    {
        $row = DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND INDEX_NAME = ?",
            [$table, $index]
        );

        return (int) ($row->total ?? 0) > 0;
    }

    private function foreignKeyExists(string $table, string $constraint): bool
    {
        $row = DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ?
               AND CONSTRAINT_TYPE = 'FOREIGN KEY'",
            [$table, $constraint]
        );

        return (int) ($row->total ?? 0) > 0;
    }

    private function syncUsernameSequence(): void
    {
        if (!Schema::hasTable('ms_sequence')) {
            return;
        }

        $row = DB::selectOne(
            "SELECT MAX(CAST(SUBSTRING(username, 4) AS UNSIGNED)) AS max_value
             FROM ms_pengguna
             WHERE username REGEXP '^GNR[0-9]+$'"
        );

        $max = (int) ($row->max_value ?? 0);
        $sequence = DB::table('ms_sequence')->where('name', 'generus_username')->first();

        if (!$sequence) {
            DB::table('ms_sequence')->insert([
                'name' => 'generus_username',
                'value' => $max,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } elseif ($max > (int) $sequence->value) {
            DB::table('ms_sequence')
                ->where('name', 'generus_username')
                ->update(['value' => $max, 'updated_at' => now()]);
        }
    }
};
