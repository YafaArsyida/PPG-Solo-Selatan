<?php

namespace Tests\Feature;

use App\Http\Livewire\GenerusPortal\Dashboard;
use App\Http\Livewire\GenerusPortal\Riwayat;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;
use App\Models\PresensiKegiatanGenerus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class GenerusPortalPhase3Test extends TestCase
{
    use DatabaseTransactions;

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
        ], $overrides));
    }

    private function makeAccount(Generus $generus, string $username, bool $active = true): User
    {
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

    private function makeKegiatan(Kelompok $kelompok, string $name, string $tanggal, string $waktu = '08:00:00'): KegiatanGenerus
    {
        return KegiatanGenerus::create([
            'scope' => 'kelompok',
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_kegiatan' => $name,
            'tanggal' => $tanggal,
            'waktu' => $waktu,
            'status' => 'aktif',
            'tempat' => 'Masjid Test',
            'alamat' => 'Jl. Pengujian',
            'deskripsi' => 'Deskripsi kegiatan pengujian.',
        ]);
    }

    private function makePresensi(
        Generus $generus,
        KegiatanGenerus $kegiatan,
        string $status = 'hadir',
        ?string $tanggal = null
    ): PresensiKegiatanGenerus {
        $tanggal = $tanggal ?? now()->startOfMonth()->toDateString();

        return PresensiKegiatanGenerus::create([
            'ms_kegiatan_generus_id' => $kegiatan->ms_kegiatan_generus_id,
            'ms_generus_id' => $generus->ms_generus_id,
            'tanggal_presensi' => $tanggal,
            'waktu_hadir' => $tanggal.' 08:05:00',
            'status_hadir' => $status,
            'tempat' => 'Masjid Test',
            'alamat' => 'Jl. Pengujian',
            'verifikasi' => 'manual',
        ]);
    }

    private function uniqueUsername(): string
    {
        return 'GNR'.Str::upper(Str::random(8));
    }

    private function portalUser(string $name = 'Generus Portal'): array
    {
        $desa = $this->makeDesa('Desa '.$name);
        $kelompok = $this->makeKelompok($desa, 'Kelompok '.$name);
        $generus = $this->makeGenerus($kelompok, $name, [
            'nomor_telepon' => '081234567890',
        ]);
        $user = $this->makeAccount($generus, $this->uniqueUsername());

        return [$desa, $kelompok, $generus, $user];
    }

    public function test_portal_hanya_dapat_diakses_generus_aktif(): void
    {
        [, , $generus, $user] = $this->portalUser('Generus Aktif');

        $this->get(route('generus.dashboard'))
            ->assertRedirect(route('login.index'));

        $admin = User::create([
            'nama' => 'Admin Portal',
            'username' => $this->uniqueUsername(),
            'email' => null,
            'password' => 'admin-password',
            'peran' => 'ADMIN',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('generus.dashboard'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('generus.dashboard'))
            ->assertOk()
            ->assertSee($generus->nama_generus)
            ->assertSee($user->username);
    }

    public function test_dashboard_menghitung_presensi_milik_generus_yang_login(): void
    {
        [$desa, $kelompok, $generus, $user] = $this->portalUser('Generus Dashboard');
        $generusLain = $this->makeGenerus($kelompok, 'Generus Lain');

        $kegiatanHadir = $this->makeKegiatan($kelompok, 'Kegiatan Dashboard Hadir', now()->startOfMonth()->toDateString());
        $kegiatanIzin = $this->makeKegiatan($kelompok, 'Kegiatan Dashboard Izin', now()->startOfMonth()->toDateString());
        $kegiatanLalu = $this->makeKegiatan(
            $kelompok,
            'Kegiatan Dashboard Lalu',
            now()->subMonthNoOverflow()->startOfMonth()->toDateString()
        );

        $this->makePresensi($generus, $kegiatanHadir, 'hadir');
        $this->makePresensi($generus, $kegiatanIzin, 'izin');
        $this->makePresensi($generus, $kegiatanLalu, 'hadir', now()->subMonthNoOverflow()->startOfMonth()->toDateString());

        $this->makePresensi($generusLain, $kegiatanHadir, 'hadir');

        $this->actingAs($user);

        Livewire::test(Dashboard::class)
            ->assertViewHas('totalHadir', 2)
            ->assertViewHas('hadirBulanIni', 1)
            ->assertViewHas('totalPresensi', 3)
            ->assertSee('Kegiatan Dashboard Hadir')
            ->assertSee($desa->nama_desa)
            ->assertSee($kelompok->nama_kelompok);
    }

    public function test_riwayat_hanya_menampilkan_data_milik_generus_dan_filter_bekerja(): void
    {
        [$desa, $kelompok, $generus, $user] = $this->portalUser('Generus Riwayat');
        $generusLain = $this->makeGenerus($kelompok, 'Generus Riwayat Lain');
        $userLain = $this->makeAccount($generusLain, $this->uniqueUsername());

        $bulanIni = now()->startOfMonth()->toDateString();
        $bulanLalu = now()->subMonthNoOverflow()->startOfMonth()->toDateString();

        $kegiatanHadir = $this->makeKegiatan($kelompok, 'Kegiatan Riwayat Hadir', $bulanIni);
        $kegiatanIzin = $this->makeKegiatan($kelompok, 'Kegiatan Riwayat Izin', $bulanLalu);
        $kegiatanLain = $this->makeKegiatan($kelompok, 'Kegiatan Riwayat Lain', $bulanIni);

        $this->makePresensi($generus, $kegiatanHadir, 'hadir', $bulanIni);
        $this->makePresensi($generus, $kegiatanIzin, 'izin', $bulanLalu);
        $this->makePresensi($generusLain, $kegiatanLain, 'hadir', $bulanIni);

        $this->actingAs($user);

        $this->get(route('generus.riwayat'))
            ->assertOk()
            ->assertSee('Riwayat Presensi');

        Livewire::test(Riwayat::class)
            ->assertSee('Kegiatan Riwayat Hadir')
            ->assertSee('Kegiatan Riwayat Izin')
            ->assertDontSee('Kegiatan Riwayat Lain')
            ->set('bulan', substr($bulanIni, 0, 7))
            ->assertSee('Kegiatan Riwayat Hadir')
            ->assertDontSee('Kegiatan Riwayat Izin')
            ->set('status', 'izin')
            ->assertDontSee('Kegiatan Riwayat Hadir')
            ->assertDontSee('Kegiatan Riwayat Izin');

        $this->actingAs($userLain);

        Livewire::test(Riwayat::class)
            ->assertSee('Kegiatan Riwayat Lain')
            ->assertDontSee('Kegiatan Riwayat Hadir')
            ->assertDontSee($desa->nama_desa);
    }

    public function test_riwayat_dibatasi_sepuluh_data_per_halaman(): void
    {
        [, $kelompok, $generus, $user] = $this->portalUser('Generus Pagination');

        for ($i = 1; $i <= 11; $i++) {
            $kegiatan = $this->makeKegiatan(
                $kelompok,
                'Kegiatan Pagination '.$i,
                now()->subDays($i)->toDateString()
            );
            $this->makePresensi($generus, $kegiatan, 'hadir', now()->subDays($i)->toDateString());
        }

        $this->actingAs($user);

        Livewire::test(Riwayat::class)
            ->assertViewHas('listPresensi', function ($list) {
                return $list->perPage() === 10
                    && $list->count() === 10
                    && $list->total() === 11;
            });
    }

    public function test_detail_presensi_tidak_dapat_diakses_generus_lain(): void
    {
        [, , $generus, $user] = $this->portalUser('Generus Detail');
        [, $kelompokLain, $generusLain, $userLain] = $this->portalUser('Generus Detail Lain');

        $kegiatan = $this->makeKegiatan($kelompokLain, 'Kegiatan Detail Rahasia', now()->startOfMonth()->toDateString());
        $presensiLain = $this->makePresensi($generusLain, $kegiatan, 'hadir');

        $this->actingAs($user)
            ->get(route('generus.riwayat.detail', $presensiLain->presensi_kegiatan_generus_id))
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('generus.riwayat.detail', 999999))
            ->assertNotFound();

        $kegiatanSendiri = $this->makeKegiatan(
            $kelompokLain,
            'Kegiatan Detail Sendiri',
            now()->startOfMonth()->toDateString()
        );
        $presensiSendiri = $this->makePresensi($generus, $kegiatanSendiri, 'hadir');

        $this->actingAs($user)
            ->get(route('generus.riwayat.detail', $presensiSendiri->presensi_kegiatan_generus_id))
            ->assertOk()
            ->assertSee('Kegiatan Detail Sendiri')
            ->assertSee('Manual');
    }

    public function test_profil_menampilkan_data_generus_dan_akun(): void
    {
        [$desa, $kelompok, $generus, $user] = $this->portalUser('Generus Profil');

        $this->actingAs($user)
            ->get(route('generus.profil'))
            ->assertOk()
            ->assertSee($generus->nama_generus)
            ->assertSee($user->username)
            ->assertSee($kelompok->nama_kelompok)
            ->assertSee($desa->nama_desa)
            ->assertSee('081234567890')
            ->assertSee('Sambung');
    }

    public function test_scan_menampilkan_scanner_qr_lokal(): void
    {
        [, , , $user] = $this->portalUser('Generus Scan');

        $this->actingAs($user)
            ->get(route('generus.scan'))
            ->assertOk()
            ->assertSee('Scan Presensi')
            ->assertSee('qr-scanner-app')
            ->assertSee('assets/js/html5-qrcode.min.js')
            ->assertSee('assets/js/generus-qr-scanner.js')
            ->assertDontSee('Segera Hadir')
            ->assertDontSee('Pemindaian QR belum tersedia');
    }

    public function test_akun_nonaktif_ditolak_di_route_dan_komponen(): void
    {
        $desa = $this->makeDesa('Desa Generus Nonaktif');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Generus Nonaktif');
        $generus = $this->makeGenerus($kelompok, 'Generus Nonaktif');
        $inactiveUser = $this->makeAccount($generus, $this->uniqueUsername(), false);

        $this->actingAs($inactiveUser)
            ->get(route('generus.dashboard'))
            ->assertForbidden();

        $component = Livewire::test(Dashboard::class);
        $this->assertNotNull($component->lastResponse->exception);
        $this->assertSame(403, $component->lastResponse->exception->getStatusCode());
    }

    public function test_akun_tanpa_relasi_mendapat_halaman_informasi(): void
    {
        $user = User::create([
            'nama' => 'Generus Tanpa Relasi',
            'username' => $this->uniqueUsername(),
            'email' => null,
            'password' => 'portal-password',
            'peran' => 'GENERUS',
            'ms_generus_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('generus.dashboard'))
            ->assertRedirect(route('generus.akun-tidak-valid'));

        $this->actingAs($user)
            ->get(route('generus.akun-tidak-valid'))
            ->assertOk()
            ->assertSee('Akun belum terhubung')
            ->assertSee('Keluar');
    }

    public function test_generus_aktif_yang_membuka_halaman_akun_tidak_valid_diarahkan_kembali(): void
    {
        [, , , $user] = $this->portalUser('Generus Valid');

        $this->actingAs($user)
            ->get(route('generus.akun-tidak-valid'))
            ->assertRedirect(route('generus.dashboard'));
    }
}
