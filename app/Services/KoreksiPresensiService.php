<?php

namespace App\Services;

use App\Models\KegiatanGenerus;
use App\Models\PresensiKegiatanGenerus;
use Carbon\Carbon;
use InvalidArgumentException;

class KoreksiPresensiService
{
    public function ubahStatus(KegiatanGenerus $kegiatan, int $generusId, string $status, ?string $tanggal = null): void
    {
        if (! in_array($status, ['hadir', 'izin', 'alfa'], true)) {
            throw new InvalidArgumentException('Status kehadiran tidak valid.');
        }

        $tanggalPresensi = $tanggal
            ? Carbon::parse($tanggal)->format('Y-m-d')
            : ($kegiatan->tanggal
                ? Carbon::parse($kegiatan->tanggal)->format('Y-m-d')
                : today()->format('Y-m-d'));

        $query = PresensiKegiatanGenerus::query()
            ->where('ms_kegiatan_generus_id', $kegiatan->getKey())
            ->where('ms_generus_id', $generusId);

        if ($tanggal !== null) {
            $query->whereDate('tanggal_presensi', $tanggalPresensi);
        }

        if ($status === 'alfa') {
            $query->delete();

            return;
        }

        $existing = (clone $query)
            ->orderByDesc('presensi_kegiatan_generus_id')
            ->first();

        if ($status === 'hadir') {
            $lokasi = $kegiatan->lokasi_final;
            $payload = [
                'status_hadir' => 'hadir',
                'waktu_hadir' => $existing?->waktu_hadir ?? now(),
                'verifikasi' => ($existing && $existing->status_hadir === 'hadir' && $existing->verifikasi)
                    ? $existing->verifikasi
                    : 'manual',
                'tempat' => $existing?->tempat ?: ($lokasi['tempat'] ?? null),
                'alamat' => $existing?->alamat ?: ($lokasi['alamat'] ?? null),
                'peta' => $existing?->peta ?: ($lokasi['peta'] ?? null),
                'deskripsi' => $existing?->deskripsi === 'Izin' ? null : $existing?->deskripsi,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                PresensiKegiatanGenerus::create(array_merge($payload, [
                    'ms_kegiatan_generus_id' => $kegiatan->getKey(),
                    'ms_generus_id' => $generusId,
                    'tanggal_presensi' => $tanggalPresensi,
                ]));
            }

            return;
        }

        $payload = [
            'status_hadir' => 'izin',
            'waktu_hadir' => null,
            'verifikasi' => 'manual',
            'deskripsi' => 'Izin',
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            PresensiKegiatanGenerus::create(array_merge($payload, [
                'ms_kegiatan_generus_id' => $kegiatan->getKey(),
                'ms_generus_id' => $generusId,
                'tanggal_presensi' => $tanggalPresensi,
            ]));
        }
    }
}
