<?php

namespace Tests\Feature;

use App\Http\Livewire\GenerusPortal\Riwayat;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;
use App\Models\PresensiKegiatanGenerus;
use App\Models\User;
use App\Services\QrPresensiTokenService;
use App\Services\Reports\LaporanKegiatanEventAttendanceService;
use App\Services\Reports\LaporanKegiatanEventReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PresensiGenerusQrPhase5Test extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeDesa(string $name): Desa
    {
        return Desa::create(['nama_desa' => $name]);
    }

    private function makeKelompok(Desa $desa, string $name): Kelompok
    {
        return Kelompok::create([
            'ms_desa_id' => $desa->ms_desa_id,
            'nama_kelompok' => $name,
        ]);
    }

    private function makeGenerus(Kelompok $kelompok, string $name, array $overrides = []): Generus
    {
        return Generus::create(array_merge([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_generus' => $name,
            'status_generus' => 'sambung',
            'tanggal_lahir' => now()->subYears(20)->toDateString(),
        ], $overrides));
    }

    private function makeAccount(Generus $generus, bool $active = true): User
    {
        $username = 'GNR'.Str::upper(Str::random(8));

        return User::create([
            'nama' => $username,
            'username' => $username,
            'email' => null,
            'password' => 'portal-password',
            'peran' => 'GENERUS',
            'ms_generus_id' => $generus->ms_generus_id,
            'is_active' => $active,
        ]);
    }

    private function makeKegiatan(array $overrides = []): KegiatanGenerus
    {
        return KegiatanGenerus::create(array_merge([
            'scope' => 'kelompok',
            'nama_kegiatan' => 'Kegiatan QR '.Str::random(6),
            'tipe_kegiatan' => 'sekali',
            'tanggal' => now()->toDateString(),
            'waktu' => '08:00:00',
            'status' => 'aktif',
            'jenjang' => 'semua',
            'tempat' => 'Masjid QR',
            'alamat' => 'Jl. QR No. 1',
            'peta' => 'https://maps.example.test/qr',
        ], $overrides));
    }

    private function token(KegiatanGenerus $kegiatan, ?Carbon $expiresAt = null): string
    {
        return app(QrPresensiTokenService::class)->generate($kegiatan, $expiresAt);
    }

    private function makeContext(string $name, array $generusOverrides = [], bool $active = true): array
    {
        $desa = $this->makeDesa('Desa '.$name);
        $kelompok = $this->makeKelompok($desa, 'Kelompok '.$name);
        $generus = $this->makeGenerus($kelompok, $name, $generusOverrides);
        $user = $this->makeAccount($generus, $active);

        return [$desa, $kelompok, $generus, $user];
    }

    private function postQr(User $user, $token, array $extra = [])
    {
        return $this->actingAs($user)->postJson(
            route('generus.scan.qr'),
            array_merge(['token' => $token], $extra)
        );
    }

    public function test_tamu_tidak_dapat_mengakses_endpoint_presensi_qr(): void
    {
        $this->postJson(route('generus.scan.qr'), ['token' => 'apa-saja'])
            ->assertUnauthorized();
    }

    public function test_admin_tidak_dapat_memanggil_endpoint_presensi_qr(): void
    {
        [, $kelompok] = $this->makeContext('Admin QR');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
        ]);

        $admin = User::create([
            'nama' => 'Admin QR',
            'username' => 'ADM'.Str::upper(Str::random(8)),
            'email' => null,
            'password' => 'admin-password',
            'peran' => 'ADMIN',
            'is_active' => true,
        ]);

        $this->postQr($admin, $this->token($kegiatan))
            ->assertForbidden();
    }

    public function test_generus_nonaktif_ditolak_dengan_response_json(): void
    {
        [, $kelompok, , $user] = $this->makeContext('Generus QR Nonaktif', [], false);
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
        ]);

        $this->postQr($user, $this->token($kegiatan))
            ->assertForbidden()
            ->assertJson([
                'status' => 'error',
                'code' => 'inactive_account',
            ]);
    }

    public function test_generus_tanpa_relasi_ditolak_dengan_response_json(): void
    {
        $user = User::create([
            'nama' => 'Generus Tanpa Relasi QR',
            'username' => 'GNR'.Str::upper(Str::random(8)),
            'email' => null,
            'password' => 'portal-password',
            'peran' => 'GENERUS',
            'ms_generus_id' => null,
            'is_active' => true,
        ]);

        $this->postQr($user, 'token-palsu')
            ->assertForbidden()
            ->assertJson([
                'status' => 'error',
                'code' => 'no_generus',
            ]);
    }

    public function test_token_wajib_ada_dan_harus_berupa_string(): void
    {
        [, , , $user] = $this->makeContext('Generus Token Required');

        $this->actingAs($user)
            ->postJson(route('generus.scan.qr'), [])
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'invalid_token',
            ]);

        $this->actingAs($user)
            ->postJson(route('generus.scan.qr'), ['token' => ['bukan-string']])
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'invalid_token',
            ]);
    }

    public function test_token_palsu_ditolak(): void
    {
        [, , , $user] = $this->makeContext('Generus Token Palsu');

        $this->postQr($user, 'token-yang-tidak-pernah-dibuat')
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'invalid_token',
            ]);
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        [, $kelompok, $generus, $user] = $this->makeContext('Generus Token Expired');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
        ]);

        $token = $this->token($kegiatan, now()->subMinute());

        $this->postQr($user, $token)
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'expired',
                'message' => 'QR kegiatan sudah kedaluwarsa.',
            ]);

        $this->assertSame(0, PresensiKegiatanGenerus::where('ms_generus_id', $generus->ms_generus_id)->count());
    }

    public function test_token_untuk_kegiatan_yang_sudah_tidak_ada_ditolak(): void
    {
        [, $kelompok, , $user] = $this->makeContext('Generus Token Hilang');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
        ]);
        $token = $this->token($kegiatan);

        $kegiatan->delete();

        $this->postQr($user, $token)
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'invalid_token',
                'message' => 'Kegiatan tidak ditemukan.',
            ]);
    }

    public function test_kegiatan_tidak_aktif_ditolak(): void
    {
        [, $kelompok, $generus, $user] = $this->makeContext('Generus Kegiatan Nonaktif');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'status' => 'draft',
        ]);

        $this->postQr($user, $this->token($kegiatan))
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'inactive',
                'message' => 'Kegiatan tidak aktif.',
            ]);

        $this->assertSame(0, PresensiKegiatanGenerus::where('ms_generus_id', $generus->ms_generus_id)->count());
    }

    public function test_presensi_qr_berhasil_mencatat_hadir_dan_snapshot_lokasi(): void
    {
        [, $kelompok, $generus, $user] = $this->makeContext('Generus QR Sukses');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_kegiatan' => 'Kegiatan QR Sukses',
        ]);

        $response = $this->postQr($user, $this->token($kegiatan))
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'code' => 'created',
                'message' => 'Presensi berhasil dicatat.',
                'data' => [
                    'nama_kegiatan' => 'Kegiatan QR Sukses',
                    'status_hadir' => 'hadir',
                    'verifikasi' => 'qr',
                ],
            ]);

        $this->assertNotNull($response->json('data.waktu_hadir'));

        $presensi = PresensiKegiatanGenerus::where('ms_kegiatan_generus_id', $kegiatan->ms_kegiatan_generus_id)
            ->where('ms_generus_id', $generus->ms_generus_id)
            ->first();

        $this->assertNotNull($presensi);
        $this->assertSame(now()->toDateString(), Carbon::parse($presensi->tanggal_presensi)->toDateString());
        $this->assertSame('hadir', $presensi->status_hadir);
        $this->assertSame('qr', $presensi->verifikasi);
        $this->assertSame('Masjid QR', $presensi->tempat);
        $this->assertSame('Jl. QR No. 1', $presensi->alamat);
        $this->assertSame('https://maps.example.test/qr', $presensi->peta);
        $this->assertNotNull($presensi->waktu_hadir);
    }

    public function test_presensi_qr_kedua_ditolak_dan_tidak_membuat_baris_ganda(): void
    {
        [, $kelompok, $generus, $user] = $this->makeContext('Generus QR Ganda');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
        ]);
        $token = $this->token($kegiatan);

        $this->postQr($user, $token)->assertOk();

        $this->postQr($user, $token)
            ->assertStatus(409)
            ->assertJson([
                'status' => 'error',
                'code' => 'duplicate',
                'message' => 'Anda sudah melakukan presensi pada kegiatan ini.',
            ]);

        $count = PresensiKegiatanGenerus::where('ms_kegiatan_generus_id', $kegiatan->ms_kegiatan_generus_id)
            ->where('ms_generus_id', $generus->ms_generus_id)
            ->count();

        $this->assertSame(1, $count);
    }

    public function test_presensi_manual_existing_menjadi_duplikat_dan_tidak_diubah(): void
    {
        [, $kelompok, $generus, $user] = $this->makeContext('Generus QR Manual Existing');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
        ]);

        $presensi = PresensiKegiatanGenerus::create([
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'tanggal_presensi' => now()->toDateString(),
            'waktu_hadir' => now(),
            'status_hadir' => 'izin',
            'verifikasi' => 'manual',
            'deskripsi' => 'Izin',
            'tempat' => 'Masjid QR',
            'alamat' => 'Jl. QR No. 1',
            'peta' => 'https://maps.example.test/qr',
        ]);

        $this->postQr($user, $this->token($kegiatan))
            ->assertStatus(409)
            ->assertJson([
                'status' => 'error',
                'code' => 'duplicate',
                'message' => 'Anda sudah melakukan presensi pada kegiatan ini.',
            ]);

        $presensi->refresh();

        $this->assertSame('izin', $presensi->status_hadir);
        $this->assertSame('manual', $presensi->verifikasi);
        $this->assertSame(1, PresensiKegiatanGenerus::where('ms_generus_id', $generus->ms_generus_id)->count());
    }

    public function test_identitas_presensi_selalu_dari_akun_login(): void
    {
        [, $kelompok, $generus, $user] = $this->makeContext('Generus QR Login');
        $generusLain = $this->makeGenerus($kelompok, 'Generus QR Lain');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
        ]);

        $this->postQr($user, $this->token($kegiatan), [
            'ms_generus_id' => $generusLain->ms_generus_id,
        ])->assertOk();

        $this->assertDatabaseHas('presensi_kegiatan_generus', [
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'verifikasi' => 'qr',
        ]);

        $this->assertDatabaseMissing('presensi_kegiatan_generus', [
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generusLain->ms_generus_id,
        ]);
    }

    public function test_generus_dengan_status_bukan_sambung_ditolak(): void
    {
        [, $kelompok, , $user] = $this->makeContext('Generus QR Tidak Sambung', [
            'status_generus' => 'pindah sambung',
        ]);
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
        ]);

        $this->postQr($user, $this->token($kegiatan))
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'not_participant',
            ]);
    }

    public function test_scope_kelompok_berbeda_ditolak(): void
    {
        [, $kelompok, , $user] = $this->makeContext('Generus QR Kelompok');
        $desaLain = $this->makeDesa('Desa QR Kelompok Lain');
        $kelompokLain = $this->makeKelompok($desaLain, 'Kelompok QR Lain');
        $kegiatan = $this->makeKegiatan([
            'scope' => 'kelompok',
            'ms_kelompok_id' => $kelompokLain->ms_kelompok_id,
        ]);

        $this->postQr($user, $this->token($kegiatan))
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'not_participant',
            ]);
    }

    public function test_scope_desa_berbeda_ditolak(): void
    {
        [, $kelompok, , $user] = $this->makeContext('Generus QR Desa');
        $desaLain = $this->makeDesa('Desa QR Lain');
        $kelompokLain = $this->makeKelompok($desaLain, 'Kelompok Desa QR Lain');
        $kegiatan = $this->makeKegiatan([
            'scope' => 'desa',
            'ms_desa_id' => $desaLain->ms_desa_id,
            'ms_kelompok_id' => null,
        ]);

        $this->postQr($user, $this->token($kegiatan))
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'not_participant',
            ]);
    }

    public function test_scope_desa_sama_diterima(): void
    {
        [$desa, $kelompok, $generus, $user] = $this->makeContext('Generus QR Desa Sama');
        $kegiatan = $this->makeKegiatan([
            'scope' => 'desa',
            'ms_desa_id' => $desa->ms_desa_id,
            'ms_kelompok_id' => null,
        ]);

        $this->postQr($user, $this->token($kegiatan))->assertOk();

        $this->assertDatabaseHas('presensi_kegiatan_generus', [
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'verifikasi' => 'qr',
        ]);
    }

    public function test_jenjang_usia_tidak_sesuai_ditolak(): void
    {
        [, $kelompok, , $user] = $this->makeContext('Generus QR Usia', [
            'tanggal_lahir' => now()->subYears(40)->toDateString(),
        ]);
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'jenjang' => 'remaja',
        ]);

        $this->postQr($user, $this->token($kegiatan))
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'not_participant',
            ]);
    }

    public function test_kegiatan_rutin_hanya_dapat_dipresensi_pada_hari_kegiatan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-17 09:00:00'));

        [, $kelompok, $generus, $user] = $this->makeContext('Generus QR Rutin');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'tipe_kegiatan' => 'rutin',
            'hari_rutin' => ['senin'],
            'tanggal' => null,
        ]);
        $token = $this->token($kegiatan);

        $this->postQr($user, $token)
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'invalid_date',
                'message' => 'Presensi hanya bisa dilakukan pada hari kegiatan: Senin',
            ]);

        Carbon::setTestNow(Carbon::parse('2026-12-21 09:00:00'));

        $this->postQr($user, $token)->assertOk();

        $this->assertDatabaseHas('presensi_kegiatan_generus', [
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'tanggal_presensi' => '2026-12-21',
            'verifikasi' => 'qr',
        ]);
    }

    public function test_kegiatan_khusus_hanya_dapat_dipresensi_pada_jadwal(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-17 09:00:00'));

        [, $kelompok, $generus, $user] = $this->makeContext('Generus QR Khusus');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'tipe_kegiatan' => 'khusus',
            'jadwal_khusus' => [
                ['tanggal' => '2026-12-20', 'waktu' => '08:00'],
            ],
            'tanggal' => null,
        ]);
        $token = $this->token($kegiatan);

        $this->postQr($user, $token)
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'invalid_date',
                'message' => 'Presensi hanya bisa dilakukan sesuai jadwal kegiatan',
            ]);

        Carbon::setTestNow(Carbon::parse('2026-12-20 09:00:00'));

        $this->postQr($user, $token)->assertOk();

        $this->assertDatabaseHas('presensi_kegiatan_generus', [
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'tanggal_presensi' => '2026-12-20',
            'verifikasi' => 'qr',
        ]);
    }

    public function test_kegiatan_sekali_hanya_dapat_dipresensi_pada_tanggal_kegiatan(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-17 09:00:00'));

        [, $kelompok, $generus, $user] = $this->makeContext('Generus QR Sekali');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'tipe_kegiatan' => 'sekali',
            'tanggal' => '2026-12-18',
        ]);
        $token = $this->token($kegiatan);

        $this->postQr($user, $token)
            ->assertUnprocessable()
            ->assertJson([
                'status' => 'error',
                'code' => 'invalid_date',
            ]);

        Carbon::setTestNow(Carbon::parse('2026-12-18 09:00:00'));

        $this->postQr($user, $token)->assertOk();

        $this->assertDatabaseHas('presensi_kegiatan_generus', [
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'tanggal_presensi' => '2026-12-18',
            'verifikasi' => 'qr',
        ]);
    }

    public function test_endpoint_qr_hanya_menerima_method_post(): void
    {
        [, , , $user] = $this->makeContext('Generus QR Method');

        $this->actingAs($user)
            ->getJson(route('generus.scan.qr'))
            ->assertStatus(405);
    }

    public function test_riwayat_detail_menampilkan_label_verifikasi_qr(): void
    {
        [, $kelompok, $generus, $user] = $this->makeContext('Generus QR Riwayat');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_kegiatan' => 'Kegiatan QR Riwayat Detail',
        ]);

        $this->postQr($user, $this->token($kegiatan))->assertOk();

        $presensi = PresensiKegiatanGenerus::where('ms_generus_id', $generus->ms_generus_id)
            ->where('ms_kegiatan_generus_id', $kegiatan->ms_kegiatan_generus_id)
            ->firstOrFail();

        $this->actingAs($user)
            ->get(route('generus.riwayat.detail', $presensi->presensi_kegiatan_generus_id))
            ->assertOk()
            ->assertSee('Kegiatan QR Riwayat Detail')
            ->assertSee('QR');
    }

    public function test_presensi_qr_masuk_ke_laporan_event_dan_tampil_dengan_label_qr(): void
    {
        [, $kelompok, $generus, $user] = $this->makeContext('Generus QR Laporan');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_kegiatan' => 'Kegiatan QR Laporan',
        ]);

        $this->postQr($user, $this->token($kegiatan))->assertOk();

        $reportService = app(LaporanKegiatanEventReportService::class);
        $reportData = $reportService->getData((int) $kegiatan->ms_kegiatan_generus_id);

        $this->assertTrue(
            $reportData['presensi']->contains(
                fn ($item) => (int) $item->ms_generus_id === (int) $generus->ms_generus_id
                    && $item->verifikasi === 'qr'
            )
        );

        $html = view('reports.laporan-kegiatan.event-report', $reportData)->render();
        $this->assertStringContainsString('<td>QR</td>', $html);

        $attendanceService = app(LaporanKegiatanEventAttendanceService::class);
        $attendanceRow = $attendanceService->getListQuery($kegiatan)
            ->get()
            ->firstWhere('ms_generus_id', $generus->ms_generus_id);

        $this->assertNotNull($attendanceRow);
        $this->assertSame(
            'QR',
            $attendanceRow->presensi_kegiatan_generus->first()?->verifikasi_label
        );
    }

    public function test_riwayat_portal_menampilkan_label_verifikasi_qr_dengan_konsisten(): void
    {
        [, $kelompok, , $user] = $this->makeContext('Generus QR Riwayat List');
        $kegiatan = $this->makeKegiatan([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_kegiatan' => 'Kegiatan QR Riwayat List',
        ]);

        $this->postQr($user, $this->token($kegiatan))->assertOk();

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->assertSee('Kegiatan QR Riwayat List')
            ->assertSee('QR')
            ->assertDontSee('Qr');

        $this->assertSame('QR', PresensiKegiatanGenerus::labelVerifikasi('qr'));
        $this->assertSame('Kartu', PresensiKegiatanGenerus::labelVerifikasi('kartu'));
        $this->assertSame('Manual', PresensiKegiatanGenerus::labelVerifikasi('manual'));
        $this->assertSame('-', PresensiKegiatanGenerus::labelVerifikasi(null));
    }
}
