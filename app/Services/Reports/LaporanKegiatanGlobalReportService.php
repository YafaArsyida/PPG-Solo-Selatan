<?php

namespace App\Services\Reports;

use App\Http\Controllers\HelperController;
use App\Models\KegiatanGenerus;
use App\Models\PresensiKegiatanGenerus;
use Carbon\Carbon;

class LaporanKegiatanGlobalReportService
{
    public function getData(int $kegiatanId, ?string $startDate = null, ?string $endDate = null, ?array $allowedKelompokIds = null): array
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

        $targetQuery = $kegiatan
            ->targetPesertaQuery()
            ->with('ms_kelompok');

        if ($allowedKelompokIds !== null) {
            if (empty($allowedKelompokIds)) {
                $targetQuery->whereRaw('1 = 0');
            } else {
                $targetQuery->whereIn('ms_kelompok_id', $allowedKelompokIds);
            }
        }

        $targetGenerus = $targetQuery->get();

        $targetIdSet = $targetGenerus
            ->pluck('ms_generus_id')
            ->flip()
            ->all();

        $targetByKelompok = $targetGenerus->groupBy(function ($generus) {
            return (string) $generus->ms_kelompok_id;
        });

        $presensiQuery = PresensiKegiatanGenerus::query()
            ->with('ms_generus.ms_kelompok')
            ->where('ms_kegiatan_generus_id', $kegiatan->getKey());

        if ($allowedKelompokIds !== null) {
            $presensiQuery->whereHas('ms_generus', function ($q) use ($allowedKelompokIds) {
                if (empty($allowedKelompokIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('ms_kelompok_id', $allowedKelompokIds);
                }
            });
        }

        $presensis = $presensiQuery
            ->get()
            ->filter(function ($presensi) {
                return $presensi->ms_generus !== null;
            })
            ->values();

        $presensiByKelompok = $presensis->groupBy(function ($presensi) {
            return (string) optional($presensi->ms_generus)->ms_kelompok_id;
        });

        $kelompokKeys = collect($targetByKelompok->keys())
            ->merge($presensiByKelompok->keys())
            ->unique()
            ->values();

        foreach ($kelompokKeys as $kelompokKey) {
            $targetMembers = $targetByKelompok->get($kelompokKey, collect());
            $presensiKelompok = $presensiByKelompok->get($kelompokKey, collect());

            $firstTarget = $targetMembers->first();
            $firstPresensi = $presensiKelompok->first();

            $namaKelompok = $firstTarget?->ms_kelompok?->nama_kelompok
                ?? $firstPresensi?->ms_generus?->ms_kelompok?->nama_kelompok
                ?? '-';

            $targetL = $targetMembers
                ->where('jenis_kelamin', 'laki-laki')
                ->count();

            $targetP = $targetMembers
                ->where('jenis_kelamin', 'perempuan')
                ->count();

            $targetTotal = $targetMembers->count();

            $hadirCollection = $presensiKelompok
                ->where('status_hadir', 'hadir')
                ->unique('ms_generus_id')
                ->values();

            $izinCollection = $presensiKelompok
                ->where('status_hadir', 'izin')
                ->unique('ms_generus_id')
                ->values();

            $hadir = $hadirCollection->count();
            $izin = $izinCollection->count();

            $hadirL = $hadirCollection
                ->filter(function ($presensi) {
                    return optional($presensi->ms_generus)->jenis_kelamin === 'laki-laki';
                })
                ->count();

            $hadirP = $hadirCollection
                ->filter(function ($presensi) {
                    return optional($presensi->ms_generus)->jenis_kelamin === 'perempuan';
                })
                ->count();

            $izinL = $izinCollection
                ->filter(function ($presensi) {
                    return optional($presensi->ms_generus)->jenis_kelamin === 'laki-laki';
                })
                ->count();

            $izinP = $izinCollection
                ->filter(function ($presensi) {
                    return optional($presensi->ms_generus)->jenis_kelamin === 'perempuan';
                })
                ->count();

            $hadirTarget = $hadirCollection
                ->filter(function ($presensi) use ($targetIdSet) {
                    return isset($targetIdSet[$presensi->ms_generus_id]);
                })
                ->count();

            $izinTarget = $izinCollection
                ->filter(function ($presensi) use ($targetIdSet) {
                    return isset($targetIdSet[$presensi->ms_generus_id]);
                })
                ->count();

            $alfa = max(0, $targetTotal - $hadirTarget - $izinTarget);

            $rows[] = [
                'kelompok' => strtoupper($namaKelompok),
                'jumlah' => $targetTotal,
                'target_l' => $targetL,
                'target_p' => $targetP,
                'hadir' => $hadir,
                'hadir_l' => $hadirL,
                'hadir_p' => $hadirP,
                'izin' => $izin,
                'izin_l' => $izinL,
                'izin_p' => $izinP,
                'alfa' => $alfa,
                'hadir_target' => $hadirTarget,
                'izin_target' => $izinTarget,
                'p_hadir' => $this->persentase($hadirTarget, $targetTotal),
                'p_izin' => $this->persentase($izinTarget, $targetTotal),
                'p_alfa' => $this->persentase($alfa, $targetTotal),
            ];

            $grand['jumlah'] += $targetTotal;
            $grand['target_l'] += $targetL;
            $grand['target_p'] += $targetP;
            $grand['hadir'] += $hadir;
            $grand['hadir_l'] += $hadirL;
            $grand['hadir_p'] += $hadirP;
            $grand['izin'] += $izin;
            $grand['izin_l'] += $izinL;
            $grand['izin_p'] += $izinP;
            $grand['alfa'] += $alfa;
            $grand['hadir_target'] += $hadirTarget;
            $grand['izin_target'] += $izinTarget;
        }

        usort($rows, function ($a, $b) {
            return strcmp($a['kelompok'], $b['kelompok']);
        });

        $grand['p_hadir'] = $this->persentase($grand['hadir_target'], $grand['jumlah']);
        $grand['p_izin'] = $this->persentase($grand['izin_target'], $grand['jumlah']);
        $grand['p_alfa'] = $this->persentase($grand['alfa'], $grand['jumlah']);

        return $this->buildResult($kegiatan, $startDate, $endDate, $rows, $grand);
    }

    private function persentase(int $nilai, int $total): float
    {
        return $total > 0
            ? round(($nilai / $total) * 100, 2)
            : 0;
    }

    private function emptyGrandTotal(): array
    {
        return [
            'jumlah' => 0,
            'target_l' => 0,
            'target_p' => 0,
            'hadir' => 0,
            'hadir_l' => 0,
            'hadir_p' => 0,
            'izin' => 0,
            'izin_l' => 0,
            'izin_p' => 0,
            'alfa' => 0,
            'hadir_target' => 0,
            'izin_target' => 0,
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
