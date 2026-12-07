<?php

namespace App\Services\Reports;

use App\Http\Controllers\HelperController;
use App\Models\KegiatanGenerus;
use App\Models\PresensiKegiatanGenerus;
use Carbon\Carbon;

class LaporanKegiatanGlobalReportService
{
    public function getData(int $kegiatanId, ?string $startDate = null, ?string $endDate = null): array
    {
        $kegiatan = KegiatanGenerus::with([
            'ms_desa',
            'ms_kelompok',
        ])->find($kegiatanId);

        $defaultTanggal = $kegiatan?->tanggal
            ? Carbon::parse($kegiatan->tanggal)->format('Y-m-d')
            : now()->format('Y-m-d');

        $startDate = $startDate ?: $defaultTanggal;
        $endDate = $endDate ?: $defaultTanggal;

        $rows = [];
        $grand = $this->emptyGrandTotal();

        if (!$kegiatan) {
            return $this->buildResult(null, $startDate, $endDate, $rows, $grand);
        }

        if (Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
            return $this->buildResult($kegiatan, $startDate, $endDate, $rows, $grand);
        }

        // --------------------------------------------------------------------------
        // TARGET PESERTA SESUAI SCOPE KEGIATAN
        // --------------------------------------------------------------------------

        $targetGenerus = $kegiatan
            ->targetPesertaQuery()
            ->with('ms_kelompok')
            ->get();

        $targetIds = $targetGenerus->pluck('ms_generus_id')->all();

        // --------------------------------------------------------------------------
        // PRESENSI DALAM PERIODE
        // --------------------------------------------------------------------------

        $presensis = PresensiKegiatanGenerus::query()
            ->where('ms_kegiatan_generus_id', $kegiatan->getKey())
            ->whereIn('ms_generus_id', $targetIds)
            ->whereBetween('tanggal_presensi', [
                $startDate,
                $endDate,
            ])
            ->get();

        // Mapping generus -> kelompok dari target peserta
        $kelompokByGenerus = $targetGenerus->pluck(
            'ms_kelompok_id',
            'ms_generus_id'
        );

        $presensiByKelompok = $presensis->groupBy(function ($item) use ($kelompokByGenerus) {
            return $kelompokByGenerus[$item->ms_generus_id] ?? null;
        });

        // --------------------------------------------------------------------------
        // KELOMPOK TARGET
        // --------------------------------------------------------------------------

        $kelompoks = $targetGenerus
            ->filter(fn($generus) => $generus->ms_kelompok)
            ->groupBy('ms_kelompok_id')
            ->map(function ($members) {
                $kelompok = $members->first()->ms_kelompok;
                $kelompok->target_count = $members->count();

                return $kelompok;
            })
            ->sortBy('nama_kelompok')
            ->values();

        // --------------------------------------------------------------------------
        // ROWS KELOMPOK
        // --------------------------------------------------------------------------

        foreach ($kelompoks as $kelompok) {
            $jumlah = $kelompok->target_count;

            $presensiKelompok = $presensiByKelompok[$kelompok->ms_kelompok_id]
                ?? collect();

            $hadir = $presensiKelompok
                ->where('status_hadir', 'hadir')
                ->pluck('ms_generus_id')
                ->unique()
                ->count();

            $izin = $presensiKelompok
                ->where('status_hadir', 'izin')
                ->pluck('ms_generus_id')
                ->unique()
                ->count();

            $alfa = max(0, $jumlah - $hadir - $izin);

            $rows[] = [
                'kelompok' => strtoupper($kelompok->nama_kelompok),
                'jumlah' => $jumlah,
                'hadir' => $hadir,
                'izin' => $izin,
                'alfa' => $alfa,
                'p_hadir' => $this->persentase($hadir, $jumlah),
                'p_izin' => $this->persentase($izin, $jumlah),
                'p_alfa' => $this->persentase($alfa, $jumlah),
            ];

            $grand['jumlah'] += $jumlah;
            $grand['hadir'] += $hadir;
            $grand['izin'] += $izin;
            $grand['alfa'] += $alfa;
        }

        $grand['p_hadir'] = $this->persentase($grand['hadir'], $grand['jumlah']);
        $grand['p_izin'] = $this->persentase($grand['izin'], $grand['jumlah']);
        $grand['p_alfa'] = $this->persentase($grand['alfa'], $grand['jumlah']);

        return $this->buildResult($kegiatan, $startDate, $endDate, $rows, $grand);
    }

    private function persentase(int $nilai, int $total): int
    {
        return $total > 0
            ? (int) round(($nilai / $total) * 100)
            : 0;
    }

    private function emptyGrandTotal(): array
    {
        return [
            'jumlah' => 0,
            'hadir' => 0,
            'izin' => 0,
            'alfa' => 0,
            'p_hadir' => 0,
            'p_izin' => 0,
            'p_alfa' => 0,
        ];
    }

    private function buildResult(
        ?KegiatanGenerus $kegiatan,
        string $startDate,
        string $endDate,
        array $rows,
        array $grand
    ): array {
        return [
            'kegiatan' => $kegiatan,
            'namaKegiatan' => $kegiatan?->nama_kegiatan ?? '-',
            'namaDesa' => $kegiatan?->ms_desa?->nama_desa ?? '-',
            'lokasi' => $kegiatan
                ? ($kegiatan->lokasi_final['tempat'] ?? '-')
                : '-',
            'periode' => $this->formatPeriode($startDate, $endDate),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dicetakPada' => now()->format('d/m/Y H:i'),
            'rows' => $rows,
            'grandTotal' => $grand,
        ];
    }

    private function formatPeriode(string $startDate, string $endDate): string
    {
        $start = HelperController::formatTanggalIndonesia($startDate, 'd F Y');

        if ($startDate === $endDate) {
            return $start;
        }

        return $start
            . ' - '
            . HelperController::formatTanggalIndonesia($endDate, 'd F Y');
    }
}
