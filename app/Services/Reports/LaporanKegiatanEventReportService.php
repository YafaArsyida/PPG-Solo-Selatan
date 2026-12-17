<?php

namespace App\Services\Reports;

use App\Http\Controllers\HelperController;
use App\Models\KegiatanGenerus;
use App\Models\PresensiKegiatanGenerus;

class LaporanKegiatanEventReportService
{
    public function getData(int $kegiatanId, ?array $allowedKelompokIds = null): array
    {
        $kegiatan = KegiatanGenerus::with([
            'ms_desa',
            'ms_kelompok',
        ])->find($kegiatanId);

        $rows = [];
        $grand = $this->emptyGrandTotal();
        $totalInfaq = 0;
        $presensi = collect();

        if (!$kegiatan) {
            return $this->buildResult(null, $rows, $grand, $totalInfaq, $presensi);
        }

        $totalInfaq = $kegiatan->tr_infaq()->sum('nominal');

        $targetQuery = $kegiatan
            ->targetPesertaQuery()
            ->with(['ms_kelompok.ms_desa']);

        if ($allowedKelompokIds !== null) {
            if (empty($allowedKelompokIds)) {
                $targetQuery->whereRaw('1 = 0');
            } else {
                $targetQuery->whereIn('ms_kelompok_id', $allowedKelompokIds);
            }
        }

        $targetGenerus = $targetQuery->get();

        $presensiHadirQuery = PresensiKegiatanGenerus::with([
            'ms_generus.ms_kelompok',
        ])
            ->where('ms_kegiatan_generus_id', $kegiatan->getKey())
            ->where('status_hadir', 'hadir');

        if ($allowedKelompokIds !== null) {
            $presensiHadirQuery->whereHas('ms_generus', function ($q) use ($allowedKelompokIds) {
                if (empty($allowedKelompokIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('ms_kelompok_id', $allowedKelompokIds);
                }
            });
        }

        $presensiHadir = $presensiHadirQuery->get();

        $presensiQuery = PresensiKegiatanGenerus::with([
            'ms_generus.ms_kelompok.ms_desa',
        ])
            ->where('ms_kegiatan_generus_id', $kegiatan->getKey())
            ->orderBy('waktu_hadir', 'desc');

        if ($allowedKelompokIds !== null) {
            $presensiQuery->whereHas('ms_generus', function ($q) use ($allowedKelompokIds) {
                if (empty($allowedKelompokIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('ms_kelompok_id', $allowedKelompokIds);
                }
            });
        }

        $presensi = $presensiQuery->get();

        $groupedTarget = $targetGenerus->groupBy('ms_kelompok_id');
        $groupedPresensi = $presensiHadir->groupBy('ms_generus.ms_kelompok_id');

        foreach ($groupedTarget as $kelompokId => $members) {
            $kelompok = optional($members->first())->ms_kelompok;

            $targetL = $members
                ->where('jenis_kelamin', 'laki-laki')
                ->count();

            $targetP = $members
                ->where('jenis_kelamin', 'perempuan')
                ->count();

            $targetTotal = $targetL + $targetP;

            $hadirCollection = $groupedPresensi[$kelompokId] ?? collect();

            $hadirL = $hadirCollection
                ->filter(function ($item) {
                    return optional($item->ms_generus)->jenis_kelamin === 'laki-laki';
                })
                ->count();

            $hadirP = $hadirCollection
                ->filter(function ($item) {
                    return optional($item->ms_generus)->jenis_kelamin === 'perempuan';
                })
                ->count();

            $hadirTotal = $hadirL + $hadirP;

            $alfa = max(0, $targetTotal - $hadirTotal);

            $presentase = $targetTotal > 0
                ? (int) round(($hadirTotal / $targetTotal) * 100)
                : 0;

            $rows[] = [
                'kelompok' => strtoupper($kelompok?->nama_kelompok ?? '-'),
                'target_l' => $targetL,
                'target_p' => $targetP,
                'target_total' => $targetTotal,
                'hadir_l' => $hadirL,
                'hadir_p' => $hadirP,
                'hadir_total' => $hadirTotal,
                'alfa' => $alfa,
                'presentase' => $presentase,
            ];

            $grand['target_l'] += $targetL;
            $grand['target_p'] += $targetP;
            $grand['target_total'] += $targetTotal;

            $grand['hadir_l'] += $hadirL;
            $grand['hadir_p'] += $hadirP;
            $grand['hadir_total'] += $hadirTotal;

            $grand['alfa'] += $alfa;
        }

        usort($rows, function ($a, $b) {
            return $b['presentase'] <=> $a['presentase'];
        });

        return $this->buildResult($kegiatan, $rows, $grand, $totalInfaq, $presensi);
    }

    private function emptyGrandTotal(): array
    {
        return [
            'target_l' => 0,
            'target_p' => 0,
            'target_total' => 0,
            'hadir_l' => 0,
            'hadir_p' => 0,
            'hadir_total' => 0,
            'alfa' => 0,
        ];
    }

    private function buildResult(
        ?KegiatanGenerus $kegiatan,
        array $rows,
        array $grand,
        int $totalInfaq,
        $presensi
    ): array {
        return [
            'kegiatan' => $kegiatan,
            'namaKegiatan' => $kegiatan?->nama_kegiatan ?? '-',
            'namaDesa' => $kegiatan?->ms_desa?->nama_desa ?? '-',
            'lokasi' => $kegiatan
                ? ($kegiatan->lokasi_final['tempat'] ?? '-')
                : '-',
            'tanggal' => $kegiatan?->tanggal
                ? HelperController::formatTanggalIndonesia($kegiatan->tanggal, 'd F Y')
                : '-',
            'dicetakPada' => now()->format('d/m/Y H:i'),
            'rows' => $rows,
            'grandTotal' => $grand,
            'totalInfaq' => $totalInfaq,
            'presensi' => $presensi,
        ];
    }
}
