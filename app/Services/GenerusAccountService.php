<?php

namespace App\Services;

use App\Models\Generus;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class GenerusAccountService
{
    private const CHUNK_SIZE = 100;

    public function __construct(
        private UsernameGenerator $usernameGenerator,
        private KredensialGenerator $kredensialGenerator
    ) {}

    /**
     * Buat akun untuk Generus yang belum memiliki akun.
     * Mengembalikan kredensial plaintext hanya untuk hasil operasi saat ini.
     */
    public function generateForGenerusIds(array $generusIds, int $maxAttempts = 3): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $generusIds))));

        if (empty($ids) || $maxAttempts < 1) {
            return [];
        }

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($ids) {
                    $targets = Generus::query()
                        ->whereIn('ms_generus_id', $ids)
                        ->whereDoesntHave('pengguna')
                        ->orderBy('ms_generus_id')
                        ->lockForUpdate()
                        ->get(['ms_generus_id', 'nama_generus']);

                    if ($targets->isEmpty()) {
                        return [];
                    }

                    $usernames = $this->reserveAvailableUsernames($targets->count());
                    $now = now()->toDateTimeString();
                    $rows = [];
                    $credentials = [];

                    foreach ($targets as $index => $generus) {
                        $username = $usernames[$index];
                        $password = $this->kredensialGenerator->password();

                        $rows[] = [
                            'nama' => $username,
                            'username' => $username,
                            'email' => null,
                            'password' => Hash::make($password),
                            'peran' => 'GENERUS',
                            'ms_generus_id' => $generus->ms_generus_id,
                            'is_active' => 1,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];

                        $credentials[] = [
                            'ms_generus_id' => $generus->ms_generus_id,
                            'nama_generus' => $generus->nama_generus,
                            'username' => $username,
                            'password' => $password,
                        ];
                    }

                    foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                        DB::table('ms_pengguna')->insert($chunk);
                    }

                    return $credentials;
                });
            } catch (QueryException $e) {
                if (! $this->isDuplicateKey($e) || $attempt === $maxAttempts) {
                    throw $e;
                }
            }
        }

        return [];
    }

    /**
     * Reset password akun Generus tanpa mengubah username, relasi, atau peran.
     */
    public function resetPasswordForGenerus(int $generusId): ?array
    {
        return DB::transaction(function () use ($generusId) {
            $generus = Generus::query()
                ->with('pengguna')
                ->whereKey($generusId)
                ->lockForUpdate()
                ->first();

            if (! $generus || ! $generus->pengguna) {
                return null;
            }

            $account = $generus->pengguna;
            $password = $this->kredensialGenerator->password();

            DB::table('ms_pengguna')
                ->where('ms_pengguna_id', $account->ms_pengguna_id)
                ->update([
                    'password' => Hash::make($password),
                    'updated_at' => now()->toDateTimeString(),
                ]);

            return [
                'ms_generus_id' => $generus->ms_generus_id,
                'nama_generus' => $generus->nama_generus,
                'username' => $account->username,
                'password' => $password,
            ];
        });
    }

    private function reserveAvailableUsernames(int $count): array
    {
        $usernames = [];

        while (count($usernames) < $count) {
            $needed = $count - count($usernames);
            $block = $this->usernameGenerator->reserve($needed);

            $existing = User::query()
                ->whereIn('username', $block)
                ->pluck('username')
                ->map(fn ($username) => strtoupper((string) $username))
                ->all();

            foreach ($block as $username) {
                if (! in_array($username, $existing, true)) {
                    $usernames[] = $username;
                }
            }
        }

        return $usernames;
    }

    private function isDuplicateKey(QueryException $e): bool
    {
        return (string) $e->getCode() === '23000'
            || str_contains(strtolower($e->getMessage()), 'duplicate');
    }
}
