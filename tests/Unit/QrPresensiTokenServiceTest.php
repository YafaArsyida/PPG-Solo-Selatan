<?php

namespace Tests\Unit;

use App\Exceptions\ExpiredQrTokenException;
use App\Exceptions\InvalidQrTokenException;
use App\Models\KegiatanGenerus;
use App\Services\QrPresensiTokenService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class QrPresensiTokenServiceTest extends TestCase
{
    use DatabaseTransactions;

    private function makeKegiatan(array $overrides = []): KegiatanGenerus
    {
        return KegiatanGenerus::create(array_merge([
            'scope' => 'daerah',
            'nama_kegiatan' => 'Kegiatan QR Test',
            'tipe_kegiatan' => 'sekali',
            'tanggal' => now()->addDays(3)->toDateString(),
            'waktu' => '08:00:00',
            'status' => 'aktif',
            'tempat' => 'Masjid Test',
            'alamat' => 'Jl. Pengujian',
        ], $overrides));
    }

    public function test_token_berhasil_dibuat_dan_dapat_didekripsi(): void
    {
        $kegiatan = $this->makeKegiatan();
        $service = new QrPresensiTokenService();

        $token = $service->generate($kegiatan);

        $this->assertIsString($token);
        $this->assertNotSame('', $token);

        $payload = $service->decode($token);

        $this->assertSame(1, $payload['v']);
        $this->assertSame((int) $kegiatan->ms_kegiatan_generus_id, $payload['kid']);
        $this->assertIsInt($payload['exp']);
    }

    public function test_payload_memiliki_versi_dan_id_kegiatan_yang_benar(): void
    {
        $kegiatan = $this->makeKegiatan();
        $service = new QrPresensiTokenService();
        $expiresAt = now()->addHours(2);

        $token = $service->generate($kegiatan, $expiresAt);
        $decoded = json_decode(Crypt::decryptString($token), true);

        $this->assertSame(QrPresensiTokenService::VERSION, $decoded['v']);
        $this->assertSame((int) $kegiatan->ms_kegiatan_generus_id, $decoded['kid']);
        $this->assertSame($expiresAt->getTimestamp(), $decoded['exp']);
    }

    public function test_token_expired_ditolak(): void
    {
        $kegiatan = $this->makeKegiatan();
        $service = new QrPresensiTokenService();

        $token = $service->generate($kegiatan, now()->subMinute());

        $this->expectException(ExpiredQrTokenException::class);
        $service->validate($token);
    }

    public function test_token_rusak_ditolak(): void
    {
        $kegiatan = $this->makeKegiatan();
        $service = new QrPresensiTokenService();
        $token = $service->generate($kegiatan);

        $rusak = [
            'bukan-token',
            $token.'rusak',
            substr($token, 0, max(1, strlen($token) - 5)),
        ];

        foreach ($rusak as $candidate) {
            try {
                $service->validate($candidate);
                $this->fail('Token rusak seharusnya ditolak.');
            } catch (InvalidQrTokenException $e) {
                $this->assertSame('Token QR tidak valid.', $e->getMessage());
            }
        }
    }

    public function test_payload_dengan_versi_atau_struktur_salah_ditolak(): void
    {
        $service = new QrPresensiTokenService();

        $payloads = [
            ['v' => 99, 'kid' => 1, 'exp' => now()->addHour()->timestamp],
            ['v' => 1, 'exp' => now()->addHour()->timestamp],
            ['v' => 1, 'kid' => '1', 'exp' => now()->addHour()->timestamp],
            ['v' => 1, 'kid' => 0, 'exp' => now()->addHour()->timestamp],
            ['v' => 1, 'kid' => 1, 'exp' => -1],
        ];

        foreach ($payloads as $payload) {
            $token = Crypt::encryptString(json_encode($payload));

            try {
                $service->decode($token);
                $this->fail('Payload tidak valid seharusnya ditolak.');
            } catch (InvalidQrTokenException $e) {
                $this->assertInstanceOf(InvalidQrTokenException::class, $e);
            }
        }
    }

    public function test_id_kegiatan_tidak_terlihat_mentah_dalam_token(): void
    {
        $kegiatan = $this->makeKegiatan();
        $service = new QrPresensiTokenService();

        $token = $service->generate($kegiatan);

        $this->assertStringNotContainsString((string) $kegiatan->ms_kegiatan_generus_id, $token);
        $this->assertStringNotContainsString('"kid"', $token);
        $this->assertStringNotContainsString('"kid"', base64_decode($token, true) ?: '');
    }

    public function test_kegiatan_tidak_valid_ditolak(): void
    {
        $service = new QrPresensiTokenService();

        $token = Crypt::encryptString(json_encode([
            'v' => 1,
            'kid' => 2147483000,
            'exp' => now()->addHour()->timestamp,
        ]));

        $this->expectException(InvalidQrTokenException::class);
        $service->validate($token);
    }

    public function test_kegiatan_tidak_aktif_ditolak(): void
    {
        $kegiatan = $this->makeKegiatan(['status' => 'selesai']);
        $service = new QrPresensiTokenService();

        $token = $service->generate($kegiatan, now()->addHour());

        $this->expectException(InvalidQrTokenException::class);
        $service->validate($token);
    }

    public function test_masa_berlaku_mengikuti_jadwal_kegiatan(): void
    {
        $service = new QrPresensiTokenService();

        $tanggalSekali = now()->addDays(5);
        $sekali = $this->makeKegiatan([
            'tipe_kegiatan' => 'sekali',
            'tanggal' => $tanggalSekali->toDateString(),
        ]);

        $this->assertSame(
            Carbon::parse($tanggalSekali->toDateString())->endOfDay()->getTimestamp(),
            $service->expiresAt($sekali)->getTimestamp()
        );

        $tanggalA = now()->addDays(7)->toDateString();
        $tanggalB = now()->addDays(12)->toDateString();
        $khusus = $this->makeKegiatan([
            'tipe_kegiatan' => 'khusus',
            'tanggal' => null,
            'jadwal_khusus' => [
                ['tanggal' => $tanggalB, 'waktu' => '09:00:00'],
                ['tanggal' => $tanggalA, 'waktu' => '08:00:00'],
            ],
        ]);

        $this->assertSame(
            Carbon::parse($tanggalB)->endOfDay()->getTimestamp(),
            $service->expiresAt($khusus)->getTimestamp()
        );

        config(['presensi.qr.ttl_rutin_months' => 2]);
        $rutin = $this->makeKegiatan([
            'tipe_kegiatan' => 'rutin',
            'tanggal' => null,
        ]);

        $expiresRutin = $service->expiresAt($rutin);
        $this->assertSame(now()->addMonths(2)->toDateString(), $expiresRutin->toDateString());
        $this->assertSame('23:59:59', $expiresRutin->format('H:i:s'));
    }

    public function test_url_qr_menggunakan_https_dan_berisi_token(): void
    {
        $kegiatan = $this->makeKegiatan();
        $service = new QrPresensiTokenService();
        $token = $service->generate($kegiatan);

        $url = $service->url($token);
        $query = [];
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);

        $this->assertStringStartsWith('https://', $url);
        $this->assertStringContainsString('/generus/scan/kegiatan', $url);
        $this->assertSame($token, $query['token'] ?? null);
    }
}
