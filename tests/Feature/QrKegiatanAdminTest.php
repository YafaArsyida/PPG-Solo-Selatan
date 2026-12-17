<?php

namespace Tests\Feature;

use App\Http\Livewire\Administrasi\KegiatanGenerus\Detail;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;
use App\Models\PresensiKegiatanGenerus;
use App\Models\User;
use App\Services\QrPresensiTokenService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class QrKegiatanAdminTest extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(string $peran = 'SUPERADMIN'): User
    {
        return User::create([
            'nama' => 'Admin QR '.$peran,
            'email' => 'admin.qr.'.Str::lower(Str::random(10)).'@example.test',
            'password' => 'secret-password',
            'peran' => $peran,
            'is_active' => true,
        ]);
    }

    private function makePortalUser(): array
    {
        $desa = Desa::create(['nama_desa' => 'Desa QR '.Str::random(6)]);
        $kelompok = Kelompok::create([
            'ms_desa_id' => $desa->ms_desa_id,
            'nama_kelompok' => 'Kelompok QR '.Str::random(6),
        ]);
        $generus = Generus::create([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_generus' => 'Generus QR Test',
            'status_generus' => 'sambung',
        ]);
        $username = 'GNR'.Str::upper(Str::random(8));
        $user = User::create([
            'nama' => $username,
            'username' => $username,
            'email' => null,
            'password' => 'portal-password',
            'peran' => 'GENERUS',
            'ms_generus_id' => $generus->ms_generus_id,
            'is_active' => true,
        ]);

        return [$desa, $kelompok, $generus, $user];
    }

    private function makeKegiatan(array $overrides = []): KegiatanGenerus
    {
        return KegiatanGenerus::create(array_merge([
            'scope' => 'daerah',
            'nama_kegiatan' => 'Kegiatan QR '.Str::random(6),
            'tipe_kegiatan' => 'sekali',
            'tanggal' => now()->addDays(3)->toDateString(),
            'waktu' => '08:00:00',
            'status' => 'aktif',
            'tempat' => 'Masjid QR',
            'alamat' => 'Jl. QR',
            'deskripsi' => 'Kegiatan untuk pengujian QR.',
        ], $overrides));
    }

    public function test_qr_hanya_dapat_dibuat_oleh_role_berwenang(): void
    {
        [, , , $generusUser] = $this->makePortalUser();
        $kegiatan = $this->makeKegiatan();

        $this->get(route('administrasi.kegiatan-generus'))
            ->assertRedirect(route('login.index'));

        $this->actingAs($generusUser);
        $component = Livewire::test(Detail::class);
        $this->assertNotNull($component->lastResponse->exception);
        $this->assertSame(403, $component->lastResponse->exception->getStatusCode());

        $roleUser = User::create([
            'nama' => 'User Biasa QR',
            'email' => 'user.qr.'.Str::lower(Str::random(8)).'@example.test',
            'password' => 'secret-password',
            'peran' => 'USER',
            'is_active' => true,
        ]);

        $this->actingAs($roleUser);
        $component = Livewire::test(Detail::class);
        $this->assertNotNull($component->lastResponse->exception);
        $this->assertSame(403, $component->lastResponse->exception->getStatusCode());
    }

    public function test_admin_dan_superadmin_dapat_menampilkan_qr(): void
    {
        foreach (['ADMIN', 'SUPERADMIN'] as $peran) {
            $admin = $this->makeAdmin($peran);
            $kegiatan = $this->makeKegiatan();

            $this->actingAs($admin);

            Livewire::test(Detail::class)
                ->call('KegiatanDetail', $kegiatan->ms_kegiatan_generus_id)
                ->call('tampilkanQr')
                ->assertSet('showQr', true)
                ->assertSet('qrStatus', 'aktif')
                ->assertSee('Perbesar')
                ->assertSee('Cetak');
        }
    }

    public function test_qr_menampilkan_url_https_yang_benar(): void
    {
        config(['presensi.qr.force_https' => true]);

        $admin = $this->makeAdmin('SUPERADMIN');
        $kegiatan = $this->makeKegiatan();

        $this->actingAs($admin);

        $component = Livewire::test(Detail::class)
            ->call('KegiatanDetail', $kegiatan->ms_kegiatan_generus_id)
            ->call('tampilkanQr');

        $url = $component->get('qrUrl');

        $this->assertStringStartsWith('https://', $url);
        $this->assertStringContainsString('/generus/scan/kegiatan', $url);

        $query = [];
        parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
        $payload = app(QrPresensiTokenService::class)->decode($query['token'] ?? '');

        $this->assertSame((int) $kegiatan->ms_kegiatan_generus_id, $payload['kid']);
        $this->assertSame(1, $payload['v']);
        $this->assertGreaterThan(now()->getTimestamp(), $payload['exp']);

        $component->assertSee($url);
    }

    public function test_qr_kegiatan_tidak_aktif_menampilkan_status_tidak_aktif(): void
    {
        $admin = $this->makeAdmin('SUPERADMIN');
        $kegiatan = $this->makeKegiatan(['status' => 'draft']);

        $this->actingAs($admin);

        Livewire::test(Detail::class)
            ->call('KegiatanDetail', $kegiatan->ms_kegiatan_generus_id)
            ->call('tampilkanQr')
            ->assertSet('qrStatus', 'nonaktif')
            ->assertSee('Kegiatan Tidak Aktif');
    }

    public function test_portal_menampilkan_informasi_kegiatan_aman_dan_tidak_menulis_presensi(): void
    {
        [, $kelompok, $generus, $user] = $this->makePortalUser();
        $kegiatan = $this->makeKegiatan([
            'scope' => 'kelompok',
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_kegiatan' => 'Kegiatan Portal Aman',
        ]);

        $presensi = PresensiKegiatanGenerus::create([
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'tanggal_presensi' => now()->toDateString(),
            'waktu_hadir' => now(),
            'status_hadir' => 'hadir',
            'tempat' => 'Masjid QR',
            'alamat' => 'Jl. QR',
            'verifikasi' => 'manual',
        ]);

        $beforeCount = DB::table('presensi_kegiatan_generus')->count();
        $beforeRows = DB::table('presensi_kegiatan_generus')
            ->orderBy('presensi_kegiatan_generus_id')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();

        $service = app(QrPresensiTokenService::class);
        $token = $service->generate($kegiatan);

        $this->actingAs($user)
            ->get('/generus/scan/kegiatan?token='.urlencode($token))
            ->assertOk()
            ->assertSee('QR Valid')
            ->assertSee('Kegiatan Portal Aman')
            ->assertSee('Masjid QR')
            ->assertDontSee($token);

        $this->assertSame($beforeCount, DB::table('presensi_kegiatan_generus')->count());

        $afterRows = DB::table('presensi_kegiatan_generus')
            ->orderBy('presensi_kegiatan_generus_id')
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();

        $this->assertSame($beforeRows, $afterRows);
        $this->assertDatabaseHas('presensi_kegiatan_generus', [
            'presensi_kegiatan_generus_id' => $presensi->presensi_kegiatan_generus_id,
            'verifikasi' => 'manual',
            'status_hadir' => 'hadir',
        ]);
    }

    public function test_token_valid_membuka_portal_tidak_menulis_presensi_dan_token_rusak_atau_expired_ditolak(): void
    {
        [, $kelompok, , $user] = $this->makePortalUser();
        $kegiatan = $this->makeKegiatan([
            'scope' => 'kelompok',
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
        ]);

        $admin = $this->makeAdmin('SUPERADMIN');
        $this->actingAs($admin);

        $component = Livewire::test(Detail::class)
            ->call('KegiatanDetail', $kegiatan->ms_kegiatan_generus_id)
            ->call('tampilkanQr');

        $countAfterQr = DB::table('presensi_kegiatan_generus')->count();

        $service = app(QrPresensiTokenService::class);
        $validToken = $service->generate($kegiatan);
        $expiredToken = $service->generate($kegiatan, now()->subMinute());

        $this->actingAs($user);

        $this->get('/generus/scan/kegiatan?token='.urlencode($validToken))
            ->assertOk()
            ->assertSee($kegiatan->nama_kegiatan);

        $this->assertSame($countAfterQr, DB::table('presensi_kegiatan_generus')->count());

        $this->get('/generus/scan/kegiatan?token='.urlencode('token-rusak-sekali'))
            ->assertOk()
            ->assertSee('QR Tidak Valid')
            ->assertSee('QR kegiatan tidak valid.')
            ->assertDontSee('Exception')
            ->assertDontSee('Stack trace');

        $this->get('/generus/scan/kegiatan?token='.urlencode($expiredToken))
            ->assertOk()
            ->assertSee('QR Kedaluwarsa')
            ->assertSee('QR kegiatan sudah kedaluwarsa.')
            ->assertDontSee('Exception');

        $this->assertSame($countAfterQr, DB::table('presensi_kegiatan_generus')->count());
    }

    public function test_route_portal_qr_mewajibkan_login_generus(): void
    {
        [, , , $user] = $this->makePortalUser();
        $kegiatan = $this->makeKegiatan();
        $token = app(QrPresensiTokenService::class)->generate($kegiatan);

        $this->get('/generus/scan/kegiatan?token='.urlencode($token))
            ->assertRedirect(route('login.index'));

        $admin = $this->makeAdmin('ADMIN');

        $this->actingAs($admin)
            ->get('/generus/scan/kegiatan?token='.urlencode($token))
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/generus/scan/kegiatan?token='.urlencode($token))
            ->assertOk();
    }

    public function test_halaman_admin_memuat_pustaka_qr_lokal_dengan_fallback(): void
    {
        $admin = $this->makeAdmin('ADMIN');

        $response = $this->actingAs($admin)
            ->get(route('administrasi.kegiatan-generus'));

        $response->assertOk()
            ->assertSee('assets/js/qrcode.min.js', false)
            ->assertSee('loadQrKegiatanLibrary', false)
            ->assertSee('Pustaka QR belum termuat', false);

        $response->assertSeeInOrder([
            'assets/js/qrcode.min.js',
            'window.loadQrKegiatanLibrary',
        ], false);
    }
}
