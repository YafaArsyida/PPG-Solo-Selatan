<?php

namespace App\Services;

use App\Http\Controllers\HelperController;
use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\PresensiKegiatanGenerus;
use App\Support\PresensiResult;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PresensiGenerusService
{
    public const METODE_VALID = ['manual', 'kartu', 'qr'];

    public function catat(
        KegiatanGenerus $kegiatan,
        Generus $generus,
        string $metode,
        ?CarbonInterface $waktu = null
    ): PresensiResult {
        if (! in_array($metode, self::METODE_VALID, true)) {
            throw new InvalidArgumentException('Metode presensi tidak valid.');
        }

        if ($kegiatan->status !== 'aktif') {
            return PresensiResult::failed('inactive', 'Kegiatan tidak aktif.');
        }

        $generus->loadMissing('ms_kelompok');

        if (! $this->isPesertaKegiatan($kegiatan, $generus)) {
            return PresensiResult::failed(
                'not_participant',
                'Anda tidak termasuk peserta kegiatan ini.'
            );
        }

        $waktuPresensi = $waktu ? Carbon::instance($waktu) : now();
        $tanggalPresensi = $waktuPresensi->toDateString();

        if ($pesanTanggal = $this->validasiTanggalKegiatan($kegiatan, $tanggalPresensi)) {
            return PresensiResult::failed('invalid_date', $pesanTanggal);
        }

        $lokasi = $kegiatan->lokasi_final;

        try {
            $presensi = DB::transaction(function () use (
                $kegiatan,
                $generus,
                $metode,
                $tanggalPresensi,
                $waktuPresensi,
                $lokasi
            ) {
                return PresensiKegiatanGenerus::query()->firstOrCreate(
                    [
                        'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
                        'ms_generus_id' => $generus->ms_generus_id,
                        'tanggal_presensi' => $tanggalPresensi,
                    ],
                    [
                        'waktu_hadir' => $waktuPresensi,
                        'status_hadir' => 'hadir',
                        'verifikasi' => $metode,
                        'deskripsi' => $metode === 'qr'
                            ? 'Presensi via QR'
                            : 'Presensi via '.ucfirst($metode),
                        'tempat' => $lokasi['tempat'] ?? null,
                        'alamat' => $lokasi['alamat'] ?? null,
                        'peta' => $lokasi['peta'] ?? null,
                    ]
                );
            });
        } catch (QueryException $e) {
            if ($this->isDuplicateKey($e)) {
                return PresensiResult::failed(
                    'duplicate',
                    'Anda sudah melakukan presensi pada kegiatan ini.'
                );
            }

            throw $e;
        }

        if (! $presensi->wasRecentlyCreated) {
            return PresensiResult::failed(
                'duplicate',
                'Anda sudah melakukan presensi pada kegiatan ini.'
            );
        }

        return PresensiResult::created($presensi);
    }

    public function isPesertaKegiatan(KegiatanGenerus $kegiatan, Generus $generus): bool
    {
        if ($generus->status_generus !== 'sambung') {
            return false;
        }

        if ($kegiatan->scope === 'desa' && $kegiatan->ms_desa_id) {
            $desaId = $generus->ms_kelompok?->ms_desa_id;

            if ((int) $desaId !== (int) $kegiatan->ms_desa_id) {
                return false;
            }
        }

        if ($kegiatan->scope === 'kelompok' && $kegiatan->ms_kelompok_id) {
            if ((int) $generus->ms_kelompok_id !== (int) $kegiatan->ms_kelompok_id) {
                return false;
            }
        }

        if ($kegiatan->jenjang && $kegiatan->jenjang !== 'semua') {
            [$min, $max] = Generus::jenjangUsiaMap()[$kegiatan->jenjang] ?? [0, 100];

            $usia = $generus->usia;

            if ($usia === null || $usia < $min || $usia > $max) {
                return false;
            }
        }

        return true;
    }

    public function validasiTanggalKegiatan(KegiatanGenerus $kegiatan, ?string $tanggalPresensi = null): ?string
    {
        $tanggal = $tanggalPresensi
            ? Carbon::parse($tanggalPresensi)
            : Carbon::today();

        switch ($kegiatan->tipe_kegiatan) {
            case 'rutin':
                $hariMap = [
                    1 => 'senin',
                    2 => 'selasa',
                    3 => 'rabu',
                    4 => 'kamis',
                    5 => 'jumat',
                    6 => 'sabtu',
                    7 => 'minggu',
                ];

                $hariIni = $hariMap[$tanggal->dayOfWeekIso] ?? null;
                $hariRutin = $kegiatan->hari_rutin ?? [];

                if (! in_array($hariIni, $hariRutin, true)) {
                    return 'Presensi hanya bisa dilakukan pada hari kegiatan: '.
                        ($kegiatan->hari_label ?? '-');
                }

                break;

            case 'khusus':
                $jadwal = collect($kegiatan->jadwal_khusus ?? [])
                    ->pluck('tanggal')
                    ->filter()
                    ->map(fn ($itemTanggal) => Carbon::parse($itemTanggal)->toDateString());

                if (! $jadwal->contains($tanggal->toDateString())) {
                    return 'Presensi hanya bisa dilakukan sesuai jadwal kegiatan';
                }

                break;

            case 'sekali':
            default:
                if (! $kegiatan->tanggal) {
                    break;
                }

                $tanggalKegiatan = Carbon::parse($kegiatan->tanggal)->toDateString();

                if ($tanggal->toDateString() !== $tanggalKegiatan) {
                    return 'Presensi hanya bisa dilakukan di tanggal kegiatan: '.
                        HelperController::formatTanggalIndonesia($tanggalKegiatan, 'd F Y');
                }

                break;
        }

        return null;
    }

    protected function isDuplicateKey(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000'
            || $driverCode === 1062
            || stripos($e->getMessage(), 'Duplicate entry') !== false;
    }
}
