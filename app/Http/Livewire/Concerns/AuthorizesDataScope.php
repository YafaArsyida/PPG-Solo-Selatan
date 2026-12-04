<?php

namespace App\Http\Livewire\Concerns;

use App\Models\Desa;
use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;

trait AuthorizesDataScope
{
    protected function accessibleDesaQuery()
    {
        return Desa::accessibleBy(auth()->user());
    }

    protected function accessibleKelompokQuery()
    {
        return Kelompok::accessibleBy(auth()->user());
    }

    protected function ensureDesaAccessible($desaId): void
    {
        if ($desaId === null || $desaId === '') {
            return;
        }

        abort_unless(
            $this->accessibleDesaQuery()
                ->where('ms_desa_id', $desaId)
                ->exists(),
            403,
            'Anda tidak memiliki akses ke desa ini.'
        );
    }

    protected function ensureKelompokAccessible($kelompokId): void
    {
        if ($kelompokId === null || $kelompokId === '') {
            return;
        }

        abort_unless(
            $this->accessibleKelompokQuery()
                ->where('ms_kelompok_id', $kelompokId)
                ->exists(),
            403,
            'Anda tidak memiliki akses ke kelompok ini.'
        );
    }

    protected function ensureGenerusAccessible($generusId): void
    {
        if ($generusId === null || $generusId === '') {
            return;
        }

        $generus = Generus::find($generusId);

        abort_unless($generus, 404);

        abort_unless(
            $this->accessibleKelompokQuery()
                ->where('ms_kelompok_id', $generus->ms_kelompok_id)
                ->exists(),
            403,
            'Anda tidak memiliki akses ke data generus ini.'
        );
    }

    protected function ensureKegiatanAccessible($kegiatanId): void
    {
        if ($kegiatanId === null || $kegiatanId === '') {
            return;
        }

        $kegiatan = KegiatanGenerus::find($kegiatanId);

        abort_unless($kegiatan, 404);

        $user = auth()->user();

        if ($user && $user->isSuperAdmin()) {
            return;
        }

        if ($kegiatan->scope === 'daerah') {
            return;
        }

        if ($kegiatan->scope === 'desa') {
            abort_unless(
                $this->accessibleDesaQuery()
                    ->where('ms_desa_id', $kegiatan->ms_desa_id)
                    ->exists(),
                403,
                'Anda tidak memiliki akses ke kegiatan ini.'
            );

            return;
        }

        if ($kegiatan->scope === 'kelompok') {
            abort_unless(
                $this->accessibleKelompokQuery()
                    ->where('ms_kelompok_id', $kegiatan->ms_kelompok_id)
                    ->exists(),
                403,
                'Anda tidak memiliki akses ke kegiatan ini.'
            );

            return;
        }

        abort(403, 'Anda tidak memiliki akses ke kegiatan ini.');
    }

    protected function ensureKegiatanManageable($kegiatanId): void
    {
        if ($kegiatanId === null || $kegiatanId === '') {
            return;
        }

        $kegiatan = KegiatanGenerus::find($kegiatanId);

        abort_unless($kegiatan, 404);

        $user = auth()->user();

        if ($user && $user->isSuperAdmin()) {
            return;
        }

        if ($kegiatan->scope === 'daerah') {
            abort_unless($this->hasDaerahAccess(), 403, 'Anda tidak memiliki akses ke kegiatan ini.');

            return;
        }

        if ($kegiatan->scope === 'desa') {
            abort_unless(
                $this->accessibleDesaQuery()
                    ->where('ms_desa_id', $kegiatan->ms_desa_id)
                    ->exists(),
                403,
                'Anda tidak memiliki akses ke kegiatan ini.'
            );

            return;
        }

        if ($kegiatan->scope === 'kelompok') {
            abort_unless(
                $this->accessibleKelompokQuery()
                    ->where('ms_kelompok_id', $kegiatan->ms_kelompok_id)
                    ->exists(),
                403,
                'Anda tidak memiliki akses ke kegiatan ini.'
            );

            return;
        }

        abort(403, 'Anda tidak memiliki akses ke kegiatan ini.');
    }

    protected function ensureKegiatanScopeAllowed(string $scope): void
    {
        if ($scope !== 'daerah') {
            return;
        }

        abort_unless($this->hasDaerahAccess(), 403, 'Anda tidak memiliki akses untuk kegiatan daerah.');
    }

    protected function hasDaerahAccess(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->ms_akses_pengguna->contains('scope_type', 'daerah');
    }
}
