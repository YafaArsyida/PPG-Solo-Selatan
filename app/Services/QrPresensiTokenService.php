<?php

namespace App\Services;

use App\Exceptions\ExpiredQrTokenException;
use App\Exceptions\InvalidQrTokenException;
use App\Models\KegiatanGenerus;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;

class QrPresensiTokenService
{
    public const VERSION = 1;

    public function generate(KegiatanGenerus $kegiatan, ?CarbonInterface $expiresAt = null): string
    {
        $kegiatanId = (int) $kegiatan->getKey();

        if (! $kegiatan->exists || $kegiatanId <= 0) {
            throw new InvalidQrTokenException('Kegiatan tidak valid.');
        }

        $expiresAt = $expiresAt
            ? Carbon::instance($expiresAt)
            : $this->expiresAt($kegiatan);

        $payload = json_encode([
            'v' => self::VERSION,
            'kid' => $kegiatanId,
            'exp' => $expiresAt->getTimestamp(),
        ]);

        if ($payload === false) {
            throw new InvalidQrTokenException('Token QR gagal dibuat.');
        }

        return Crypt::encryptString($payload);
    }

    public function decode(string $token): array
    {
        $token = trim($token);

        if ($token === '' || strlen($token) > 4096) {
            throw new InvalidQrTokenException('Token QR tidak valid.');
        }

        try {
            $decrypted = Crypt::decryptString($token);
        } catch (DecryptException $e) {
            throw new InvalidQrTokenException('Token QR tidak valid.');
        } catch (\Throwable $e) {
            throw new InvalidQrTokenException('Token QR tidak valid.');
        }

        $payload = json_decode($decrypted, true);

        if (! is_array($payload)) {
            throw new InvalidQrTokenException('Token QR tidak valid.');
        }

        foreach (['v', 'kid', 'exp'] as $key) {
            if (! array_key_exists($key, $payload)) {
                throw new InvalidQrTokenException('Token QR tidak valid.');
            }
        }

        if (! is_int($payload['v']) || $payload['v'] !== self::VERSION) {
            throw new InvalidQrTokenException('Versi token QR tidak didukung.');
        }

        if (! is_int($payload['kid']) || $payload['kid'] <= 0) {
            throw new InvalidQrTokenException('Token QR tidak valid.');
        }

        if (! is_int($payload['exp']) || $payload['exp'] <= 0) {
            throw new InvalidQrTokenException('Token QR tidak valid.');
        }

        return [
            'v' => $payload['v'],
            'kid' => $payload['kid'],
            'exp' => $payload['exp'],
        ];
    }

    public function validate(string $token): KegiatanGenerus
    {
        $payload = $this->decode($token);

        if ($payload['exp'] <= now()->getTimestamp()) {
            throw new ExpiredQrTokenException('QR kegiatan sudah kedaluwarsa.');
        }

        $kegiatan = KegiatanGenerus::find($payload['kid']);

        if (! $kegiatan) {
            throw new InvalidQrTokenException('Kegiatan tidak ditemukan.');
        }

        if ($kegiatan->status !== 'aktif') {
            throw new InvalidQrTokenException('Kegiatan tidak aktif.');
        }

        return $kegiatan;
    }

    public function expiresAt(KegiatanGenerus $kegiatan): Carbon
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');

        if ($kegiatan->tipe_kegiatan === 'sekali' && $kegiatan->tanggal) {
            return Carbon::parse($kegiatan->tanggal, $timezone)->endOfDay();
        }

        if ($kegiatan->tipe_kegiatan === 'khusus') {
            $tanggalJadwal = collect($kegiatan->jadwal_khusus ?? [])
                ->pluck('tanggal')
                ->filter()
                ->map(fn ($tanggal) => Carbon::parse($tanggal, $timezone))
                ->sort()
                ->values();

            if ($tanggalJadwal->isNotEmpty()) {
                return $tanggalJadwal->last()->endOfDay();
            }

            if ($kegiatan->tanggal) {
                return Carbon::parse($kegiatan->tanggal, $timezone)->endOfDay();
            }
        }

        $months = max(1, (int) config('presensi.qr.ttl_rutin_months', 6));

        return now($timezone)->addMonths($months)->endOfDay();
    }

    public function url(string $token): string
    {
        $url = route('generus.scan.kegiatan', ['token' => $token], true);

        if (config('presensi.qr.force_https', true) && str_starts_with(strtolower($url), 'http://')) {
            $url = 'https://'.substr($url, 7);
        }

        return $url;
    }
}
