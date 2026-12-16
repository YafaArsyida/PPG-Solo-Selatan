<?php

namespace App\Http\Livewire\Concerns;

use App\Models\Generus;

trait AuthorizesGenerusPortal
{
    protected function portalGenerus(): Generus
    {
        $user = auth()->user();

        abort_unless($user && $user->isGenerus(), 403);
        abort_unless((bool) $user->is_active, 403, 'Akun Anda tidak aktif.');

        $generus = $user->generus()
            ->with('ms_kelompok.ms_desa')
            ->first();

        abort_unless($generus, 403, 'Akun belum terhubung ke data Generus.');

        return $generus;
    }
}
