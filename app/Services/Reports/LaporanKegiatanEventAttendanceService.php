<?php

namespace App\Services\Reports;

use App\Models\KegiatanGenerus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LaporanKegiatanEventAttendanceService
{
    public function getListQuery(KegiatanGenerus $kegiatan, array $filters = []): Builder
    {
        return $this->applyFilters($this->baseQuery($kegiatan), $filters)
            ->with([
                'ms_kelompok.ms_desa',
                'presensi_kegiatan_generus' => function ($query) use ($kegiatan) {
                    $query->where('ms_kegiatan_generus_id', $kegiatan->getKey())
                        ->orderByDesc('waktu_hadir')
                        ->orderByDesc('presensi_kegiatan_generus_id');
                },
            ])
            ->orderByRaw($this->statusOrderSql(), [$kegiatan->getKey()])
            ->orderBy('nama_generus');
    }

    public function getSummary(KegiatanGenerus $kegiatan, array $filters = []): array
    {
        $base = $this->applyFilters($this->baseQuery($kegiatan), $filters);

        $hadir = (clone $base)
            ->whereHas('presensi_kegiatan_generus', function ($query) use ($kegiatan) {
                $query->where('ms_kegiatan_generus_id', $kegiatan->getKey())
                    ->where('status_hadir', 'hadir');
            })
            ->count();

        $izin = (clone $base)
            ->whereHas('presensi_kegiatan_generus', function ($query) use ($kegiatan) {
                $query->where('ms_kegiatan_generus_id', $kegiatan->getKey())
                    ->where('status_hadir', 'izin');
            })
            ->count();

        $total = (clone $base)->count();

        $target = $this->applyFilters($this->targetQuery($kegiatan), $filters);
        $targetTotal = (clone $target)->count();

        $hadirTarget = (clone $target)
            ->whereHas('presensi_kegiatan_generus', function ($query) use ($kegiatan) {
                $query->where('ms_kegiatan_generus_id', $kegiatan->getKey())
                    ->where('status_hadir', 'hadir');
            })
            ->count();

        $izinTarget = (clone $target)
            ->whereHas('presensi_kegiatan_generus', function ($query) use ($kegiatan) {
                $query->where('ms_kegiatan_generus_id', $kegiatan->getKey())
                    ->where('status_hadir', 'izin');
            })
            ->count();

        $alfa = max(0, $targetTotal - $hadirTarget - $izinTarget);

        return [
            'hadir' => $hadir,
            'izin' => $izin,
            'alfa' => $alfa,
            'total' => $total,
            'target' => $targetTotal,
        ];
    }

    public function getAlfaQuery(KegiatanGenerus $kegiatan, array $filters = []): Builder
    {
        return $this->applyFilters($this->targetQuery($kegiatan), $filters)
            ->whereDoesntHave('presensi_kegiatan_generus', function ($query) use ($kegiatan) {
                $query->where('ms_kegiatan_generus_id', $kegiatan->getKey())
                    ->whereIn('status_hadir', ['hadir', 'izin']);
            })
            ->with([
                'ms_kelompok.ms_desa',
                'presensi_kegiatan_generus' => function ($query) use ($kegiatan) {
                    $query->where('ms_kegiatan_generus_id', $kegiatan->getKey())
                        ->orderByDesc('waktu_hadir')
                        ->orderByDesc('presensi_kegiatan_generus_id');
                },
            ])
            ->orderBy('nama_generus');
    }

    public function getAlfa(KegiatanGenerus $kegiatan, array $filters = []): Collection
    {
        return $this->getAlfaQuery($kegiatan, $filters)->get();
    }

    private function baseQuery(KegiatanGenerus $kegiatan): Builder
    {
        return $kegiatan->realisasiPesertaQuery();
    }

    private function targetQuery(KegiatanGenerus $kegiatan): Builder
    {
        return $kegiatan->targetPesertaQuery();
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where('nama_generus', 'like', '%' . $search . '%');
            })
            ->when($filters['gender'] ?? null, function ($query, $gender) {
                $query->where('jenis_kelamin', $gender);
            })
            ->when($filters['ms_kelompok_id'] ?? null, function ($query, $kelompokId) {
                $query->where('ms_kelompok_id', $kelompokId);
            })
            ->when(array_key_exists('allowed_kelompok_ids', $filters) && $filters['allowed_kelompok_ids'] !== null, function ($query) use ($filters) {
                $ids = $filters['allowed_kelompok_ids'];

                if (empty($ids)) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('ms_kelompok_id', $ids);
                }
            });
    }

    private function statusOrderSql(): string
    {
        return "CASE COALESCE((
            SELECT status_hadir
            FROM presensi_kegiatan_generus
            WHERE presensi_kegiatan_generus.ms_generus_id = ms_generus.ms_generus_id
                AND presensi_kegiatan_generus.ms_kegiatan_generus_id = ?
            ORDER BY presensi_kegiatan_generus.waktu_hadir DESC,
                presensi_kegiatan_generus.presensi_kegiatan_generus_id DESC
            LIMIT 1
        ), 'alfa')
            WHEN 'hadir' THEN 1
            WHEN 'izin' THEN 2
            WHEN 'sakit' THEN 3
            WHEN 'alfa' THEN 4
            ELSE 3
        END";
    }
}
