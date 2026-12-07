<?php

namespace App\Services\Reports;

use App\Http\Controllers\HelperController;
use App\Models\KegiatanGenerus;
use App\Models\PresensiKegiatanGenerus;

class LaporanKegiatanEventReportService
{
    public function getData(int $kegiatanId): array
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

        // TARGET PESERTA
        $targetGenerus = $kegiatan
            ->targetPesertaQuery()
            ->with(['ms_kelompok.ms_desa'])
            ->get();

        // PRESENSI HADIR
        $presensiHadir = PresensiKegiatanGenerus::with([
            'ms_generus.ms_kelompok',
        ])
            ->where('ms_kegiatan_generus_id', $kegiatan->getKey())
            ->where('status_hadir', 'hadir')
            ->get();

        // DETAIL PRESENSI (SEMUA STATUS)
        $presensi = PresensiKegiatanGenerus::with([
            'ms_generus.ms_kelompok.ms_desa',
        ])
            ->where('ms_kegiatan_generus_id', $kegiatan->getKey())
            ->orderBy('waktu_hadir', 'desc')
            ->get();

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
