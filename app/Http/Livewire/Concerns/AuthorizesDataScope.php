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

    protected function accessibleKelompokIds($desaId = null): array
    {
        $query = $this->accessibleKelompokQuery();

        if ($desaId !== null && $desaId !== '') {
            $query->where('ms_desa_id', $desaId);
        }

        return $query->pluck('ms_kelompok_id')
            ->map(fn ($id) => (int) $id)
            ->all();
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

    protected function ensureCanCreateDesa(): void
    {
        $user = auth()->user();

        abort_unless(
            $user && $user->canCreateDesa(),
            403,
            'Anda tidak memiliki akses untuk menambah desa.'
        );
    }

    protected function ensureCanEditDesa($desaId): void
    {
        if ($desaId === null || $desaId === '') {
            return;
        }

        $user = auth()->user();

        abort_unless(
            $user && $user->canEditDesa($desaId),
            403,
            'Anda tidak memiliki akses untuk mengubah desa ini.'
        );
    }

    protected function ensureCanDeleteDesa($desaId = null): void
    {
        $user = auth()->user();

        abort_unless(
            $user && $user->canDeleteDesa(),
            403,
            'Anda tidak memiliki akses untuk menghapus desa.'
        );
    }

    protected function ensureCanCreateKelompok($desaId = null): void
    {
        $user = auth()->user();

        abort_unless(
            $user && $user->canCreateKelompok($desaId),
            403,
            'Anda tidak memiliki akses untuk menambah kelompok.'
        );
    }

    protected function ensureCanDeleteKelompok($kelompokId): void
    {
        if ($kelompokId === null || $kelompokId === '') {
            return;
        }

        $user = auth()->user();

        abort_unless(
            $user && $user->canDeleteKelompok($kelompokId),
            403,
            'Anda tidak memiliki akses untuk menghapus kelompok ini.'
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

        abort_unless(
            $user && $user->canManageKegiatan($kegiatan),
            403,
            'Anda tidak memiliki akses ke kegiatan ini.'
        );
    }

    protected function ensureKegiatanScopeAllowed(string $scope): void
    {
        $user = auth()->user();

        abort_unless(
            $user && in_array($scope, $user->allowedKegiatanScopes(), true),
            403,
            'Anda tidak memiliki akses untuk tingkat kegiatan ini.'
        );
    }

    protected function applyAccessibleKegiatanVisibility($query, $desaId, $kelompokId = null)
    {
        $allowedKelompokIds = $this->accessibleKelompokIds($desaId);

        return $query->where(function ($q) use ($desaId, $kelompokId, $allowedKelompokIds) {
            $q->where('scope', 'daerah');

            $q->orWhere(function ($qq) use ($desaId) {
                $qq->where('scope', 'desa')
                    ->where('ms_desa_id', $desaId);
            });

            $q->orWhere(function ($qq) use ($kelompokId, $allowedKelompokIds) {
                $qq->where('scope', 'kelompok');

                if ($kelompokId) {
                    $qq->where('ms_kelompok_id', $kelompokId);
                } elseif (! empty($allowedKelompokIds)) {
                    $qq->whereIn('ms_kelompok_id', $allowedKelompokIds);
                } else {
                    $qq->whereRaw('1 = 0');
                }
            });
        });
    }

    protected function hasDaerahAccess(): bool
    {
        $user = auth()->user();

        return $user ? $user->hasDaerahAccess() : false;
    }
}
