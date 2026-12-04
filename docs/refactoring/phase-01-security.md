# Phase 1 - Security & Authorization Hardening

| Item | Nilai |
|---|---|
| Aplikasi | `ppg-sragen-kota` |
| Stack | Laravel `10.48.25`, Livewire `2.12.8` |
| Tanggal | 2026-12-05 |
| Status | Selesai dengan temuan terbuka |
| Basis temuan | `docs/audit-temangenerus.md` |
| Prinsip | Tidak mengubah UI/UX dan business logic non-security |

## 1. Ringkasan Eksekutif

Phase 1 berfokus pada penutupan eskalasi hak akses dan penerapan data scope pada modul administrasi. Perbaikan utama:

- Route `/sistem/akses-pengguna` sekarang hanya untuk `SUPERADMIN`.
- Route `/sistem/template-pesan`, `/notula`, dan seluruh `/temanpengurus/*` sekarang hanya untuk `SUPERADMIN` dan `ADMIN`.
- Komponen Livewire di namespace sensitif dilindungi central guard pada `component.boot` dan `component.hydrate`.
- Data desa, kelompok, generus, kegiatan, dashboard, dan template pesan difilter berdasarkan akses pengguna.
- ADMIN non-SUPERADMIN tidak dapat menaikkan `peran` sendiri atau mengubah akses dirinya.
- Route presensi publik mendapat rate limit `60/menit` per `IP|token`.

Hasil verifikasi:

- `php -l` lulus untuk seluruh 40 file PHP yang berubah.
- `php artisan route:list -v` mengonfirmasi middleware route yang baru.
- Matriks Livewire untuk `SUPERADMIN`, `ADMIN`, dan simulasi `USER` lulus.
- Uji self-update membuktikan `peran` tetap `ADMIN` dan akses tetap `desa:1`.

Temuan yang belum ditutup: `/monitoring/kegiatan-generus` masih publik (P2-13), token presensi belum memiliki masa berlaku, dan beberapa bug fungsional di luar phase belum diperbaiki.

## 2. Ruang Lingkup dan Batasan

### Termasuk ruang lingkup

- Otorisasi route dan komponen Livewire.
- Pencegahan privilege escalation pada pengelolaan pengguna.
- Data scope untuk modul `Administrasi`.
- Guard dashboard, parameter desa, dan template pesan.
- Rate limit route presensi publik.
- Verifikasi otorisasi dengan Livewire dan `route:list`.

### Tidak termasuk ruang lingkup

- Perubahan UI/UX, layout, atau alur bisnis.
- Perbaikan migrasi dan skema database (P0-02).
- Perbaikan bug fungsional `TemplatePesan` (P1-02), `Report` kegiatan (P2-02), dan parameter kurikulum (P1-07).
- Perubahan data existing atau hardcode `ms_daerah_id = 1` (P2-11).
- Keputusan produk atas route monitoring publik (P2-13).
- Perluasan data scope ke seluruh modul non-`Administrasi`.

### Asumsi data verifikasi

- Total 10 user: 2 `SUPERADMIN`, 8 `ADMIN`, 0 `USER`.
- Desa yang tersedia: `1, 3, 7, 8, 9`.
- `ADMIN #10` hanya memiliki akses `desa:1`.
- Simulasi `USER` dilakukan dengan mengubah objek user di memori, bukan menambah data.

## 3. Temuan Audit yang Ditangani

| ID | Prioritas | Status | Ringkasan perbaikan |
|---|---|---|---|
| P0-01 | P0 | Selesai | Route sistem/TemanPengurus diberi middleware peran; komponen sensitif diberi central guard; pembuatan `SUPERADMIN` hanya oleh `SUPERADMIN`. |
| P1-08 | P1 | Selesai | `Desa::accessibleBy` dan `Kelompok::accessibleBy` dipakai pada index, form, dashboard, dan detail. |
| P2-08 | P2 | Sebagian | Route presensi publik diberi rate limit `60/menit`; masa berlaku token belum diimplementasikan. |
| P2-09 | P2 | Selesai | `dd()` pada `Sistem\Pengguna\Create/Edit` diganti `Log::error` tanpa membocorkan detail ke pengguna. |
| P2-13 | P2 | Terbuka | `/monitoring/kegiatan-generus` masih publik; membutuhkan keputusan produk. |

Perbaikan tambahan di luar register utama:

- Guard detail untuk desa, kelompok, generus, kegiatan, dan pengumuman kegiatan.
- Guard `Sistem\Pengguna\Index/Edit/ResetPassword` agar tetap mendukung halaman profil tanpa membuka pengelolaan user.
- Filter kegiatan `scope=daerah` hanya untuk pengguna dengan akses daerah.
- Guard `Parameter\Desa` dan widget dashboard terhadap desa/kegiatan di luar akses.

## 4. Perubahan Implementasi

### 4.1 Central authorization

File: `app/Providers/AppServiceProvider.php`

- Menambahkan guard pada event `component.boot` dan `component.hydrate`.
- Namespace yang dibatasi ke `SUPERADMIN,ADMIN`:
  - `TemanPengurus`, `Administrasi`
  - `AspekKurikulum`, `JenjangKurikulum`, `MateriKurikulum`, `PeriodeKurikulum`
  - `PenilaianKurikulum`, `MonitoringKurikulum`
  - `LaporanKegiatan`, `LaporanKehadiran`, `Infaq`
- Komponen `SUPERADMIN` only:
  - `Sistem\AksesPengguna\Index`
  - `Sistem\Pengguna\Create`
  - `Sistem\Pengguna\Delete`
  - `Sistem\Pengguna\Detail`
- Komponen `SUPERADMIN,ADMIN`:
  - `Sistem\TemplatePesan\Index`, `Sistem\TemplatePesan\Create`
  - `Parameter\FilterKegiatan`, `Parameter\PeriodeDesa`
  - `Parameter\PeriodeJenjangKurikulum`, `Parameter\PeriodeJenjangKelompokKurikulum`

Catatan: `Sistem\Pengguna\Index`, `Edit`, dan `ResetPassword` sengaja tidak masuk central guard karena dipakai halaman profil. Otorisasi target dilakukan di masing-masing komponen.

### 4.2 Data scope

File baru: `app/Http/Livewire/Concerns/AuthorizesDataScope.php`

Method utama:

- `accessibleDesaQuery()` dan `accessibleKelompokQuery()`
- `ensureDesaAccessible()`, `ensureKelompokAccessible()`, `ensureGenerusAccessible()`
- `ensureKegiatanAccessible()` untuk view
- `ensureKegiatanManageable()` untuk edit/hapus
- `ensureKegiatanScopeAllowed()` untuk mencegah desa-only ADMIN membuat kegiatan daerah
- `hasDaerahAccess()`

File model:

- `app/Models/Desa.php`: `scopeAccessibleBy`.
- `app/Models/Kelompok.php`: `scopeAccessibleBy`.

Aturan akses:

- `SUPERADMIN`: seluruh data.
- Akses `daerah`: seluruh desa/kelompok/generus/kegiatan dalam daerah.
- Akses `desa`: hanya desa tersebut dan kelompok/generus/kegiatan di dalamnya.
- Akses `kelompok`: hanya kelompok tersebut dan generus/kegiatan kelompok tersebut.

### 4.3 Pengelolaan pengguna dan profil

File:

- `app/Http/Livewire/Sistem/Pengguna/Create.php`
- `app/Http/Livewire/Sistem/Pengguna/Edit.php`
- `app/Http/Livewire/Sistem/Pengguna/Detail.php`
- `app/Http/Livewire/Sistem/Pengguna/Delete.php`
- `app/Http/Livewire/Sistem/Pengguna/ResetPassword.php`
- `app/Http/Livewire/Sistem/Pengguna/Index.php`

Perubahan:

- `Create` memakai `Rule::in(['SUPERADMIN','ADMIN','USER'])`, guard SUPERADMIN, dan `Log::error`.
- `Edit` memakai `authorizeTargetUser($id)`:
  - SUPERADMIN boleh edit siapa pun.
  - Non-SUPERADMIN hanya boleh edit dirinya sendiri.
  - Non-SUPERADMIN tidak dapat mengubah `peran`, `scope_type`, atau `scope_id`.
  - Update `ms_akses_pengguna` hanya dijalankan untuk SUPERADMIN.
- `Index` memuat profil milik user yang login, bukan daftar seluruh pengguna.
- `Detail`, `Delete`, dan reset password tetap dibatasi self-or-SUPERADMIN.

### 4.4 Modul Administrasi

File utama:

- `Administrasi/Desa/Index.php`, `Edit.php`, `Delete.php`, `Detail.php`
- `Administrasi/Kelompok/Index.php`, `Create.php`, `Edit.php`, `Delete.php`, `Detail.php`
- `Administrasi/Generus/Index.php`, `Create.php`, `Edit.php`, `Delete.php`, `Import.php`, `ImportKartu.php`, `Detail.php`
- `Administrasi/KegiatanGenerus/Index.php`, `Create.php`, `Edit.php`, `Delete.php`, `Detail.php`

Perubahan:

- Query index memakai `accessibleBy`.
- Form hanya menampilkan desa/kelompok yang dapat diakses.
- Listener detail memvalidasi ID sebelum memuat data.
- Edit/hapus kegiatan memakai `ensureKegiatanManageable`.
- Pembuatan kegiatan `scope=daerah` ditolak untuk desa-only ADMIN.
- List kegiatan hanya menampilkan `scope=daerah` jika pengguna memiliki akses daerah.
- Import generus dan import kartu memvalidasi desa/kelompok/generus per baris.

### 4.5 Dashboard, parameter, dan template pesan

File:

- `app/Http/Livewire/Parameter/Desa.php`
- `app/Http/Livewire/Dashboard/TotalGenerus.php`
- `app/Http/Livewire/Dashboard/TotalKelompok.php`
- `app/Http/Livewire/Dashboard/TotalKegiatan.php`
- `app/Http/Livewire/Dashboard/RankingKehadiranGenerus.php`
- `app/Http/Livewire/Dashboard/ListGenerusJenjang.php`
- `app/Http/Livewire/Dashboard/RingkasanKegiatanHariIni.php`
- `app/Http/Livewire/Sistem/TemplatePesan/Create.php`
- `app/Http/Livewire/Sistem/TemplatePesan/Index.php`

Perubahan:

- `Parameter\Desa` memakai `Desa::accessibleBy` dan memvalidasi desa pada listener/render.
- Widget dashboard memvalidasi desa yang dipilih.
- `RingkasanKegiatanHariIni` memastikan kegiatan yang dipilih memang milik desa terpilih.
- Template pesan memvalidasi desa sebelum memuat/menyimpan.

### 4.6 Route dan rate limit

File:

- `routes/web.php`
- `app/Providers/RouteServiceProvider.php`

Perubahan:

- `/sistem/akses-pengguna`: `auth` + `peran:SUPERADMIN`.
- `/sistem/template-pesan`: `auth` + `peran:SUPERADMIN,ADMIN`.
- `/sistem/profil-pengguna`: tetap `auth`.
- `/notula` dan seluruh `/temanpengurus/*`: `auth` + `peran:SUPERADMIN,ADMIN`.
- `/operasional/presensi-kegiatan/{token}` dan `/operasional/presensi-kegiatan-kartu/{token}`: `throttle:presensi`.
- Rate limiter `presensi`: `60/menit` per `IP|token`.
- `/monitoring/kegiatan-generus` tidak diubah dan tetap publik.

## 5. Verifikasi dan Bukti

### 5.1 Syntax

Perintah:

```powershell
$files = git diff --name-only -- '*.php'
foreach ($f in $files) { php -l $f }
```

Hasil:

```text
OK: all 40 changed PHP files pass php -l
```

### 5.2 Route middleware

Perintah:

```powershell
php artisan route:list -v
```

Hasil terverifikasi:

| Route | Middleware |
|---|---|
| `sistem/akses-pengguna` | `web`, `Authenticate`, `MiddlewarePeran:SUPERADMIN` |
| `sistem/template-pesan` | `web`, `Authenticate`, `MiddlewarePeran:SUPERADMIN,ADMIN` |
| `sistem/profil-pengguna` | `web`, `Authenticate` |
| `notula` | `web`, `Authenticate`, `MiddlewarePeran:SUPERADMIN,ADMIN` |
| `temanpengurus/*` | `web`, `Authenticate`, `MiddlewarePeran:SUPERADMIN,ADMIN` |
| `operasional/presensi-kegiatan*` | `web`, `ThrottleRequests:presensi` |
| `monitoring/kegiatan-generus` | `web` saja |

Catatan: `Livewire::test()` tidak menjalankan route middleware, sehingga verifikasi route dilakukan dengan `route:list -v`.

### 5.3 Matriks komponen

| Skenario | Status | Catatan |
|---|---:|---|
| SUPERADMIN `Administrasi\Desa\Index` | 200 | |
| SUPERADMIN `Sistem\AksesPengguna\Index` | 200 | |
| SUPERADMIN `Sistem\TemplatePesan\Index` | 200 | |
| ADMIN #10 `Administrasi\Desa\Index` | 200 | Hanya desa `1` terlihat |
| ADMIN #10 desa `3,7,8,9` | tidak terlihat | Tidak bocor di HTML |
| ADMIN #10 `Sistem\AksesPengguna\Index` | 403 | `Anda tidak memiliki akses ke modul ini.` |
| ADMIN #10 `Sistem\TemplatePesan\Index` | 200 | |
| ADMIN #10 `Parameter\Desa` desa inaccessible | 403 | |
| ADMIN #10 `Dashboard\TotalGenerus` desa inaccessible | 403 | `Anda tidak memiliki akses ke desa ini.` |
| ADMIN #10 `Parameter\Desa` desa accessible | 200 | |
| Simulasi USER `Administrasi\Desa\Index` | 403 | |
| Simulasi USER `Sistem\AksesPengguna\Index` | 403 | |

### 5.4 Profil dan pencegahan eskalasi

| Skenario | Status |
|---|---:|
| ADMIN `Sistem\Pengguna\Index` (profil sendiri) | 200 |
| ADMIN `Edit` mount | 200 |
| ADMIN `ResetPassword` mount | 200 |
| ADMIN `initEdit` self | 200 |
| ADMIN `initEdit` user lain | 403 |
| ADMIN `resetPassword` self | 200 |
| ADMIN `resetPassword` user lain | 403 |
| ADMIN self-update dengan `peran=SUPERADMIN` | 200, tetapi `peran` tetap `ADMIN` |
| Akses self setelah self-update | Tetap `desa:1` |

Bukti uji self-update:

```text
status=200
peran before=ADMIN after=ADMIN
access before=desa:1
access after =desa:1
access unchanged=yes
```

### 5.5 Detail dan kegiatan

| Skenario | Status |
|---|---:|
| `Desa\Detail` desa 1 | 200 |
| `Desa\Detail` desa 3 | 403 |
| `Kelompok\Detail` kelompok 1 | 200 |
| `Kelompok\Detail` kelompok 7 | 403 |
| `Generus\Detail` generus 11 | 200 |
| `Generus\Detail` generus 153 | 403 |
| `KegiatanGenerus\Detail` kegiatan 24 (desa 1) | 200 |
| `KegiatanGenerus\Detail` kegiatan 27 (desa 3) | 403 |
| `kegiatanPengumuman` kegiatan 27 | 403 |
| `KegiatanGenerus\Detail` kegiatan daerah 75 | 200 |
| `KegiatanGenerus\Index` desa-only ADMIN | 200; kegiatan daerah tidak tampil |

### 5.6 Scope kegiatan

| Skenario | Status |
|---|---:|
| Desa-only ADMIN membuat kegiatan `scope=daerah` | 403 |
| Desa-only ADMIN membuat kegiatan `scope=desa` | allowed |
| Desa-only ADMIN view kegiatan `scope=daerah` | allowed |
| Desa-only ADMIN manage kegiatan `scope=daerah` | 403 |
| View/manage kegiatan desa accessible | allowed |
| View/manage kegiatan desa inaccessible | 403 |
| View/manage kelompok inaccessible | 403 |

## 6. Dampak, Risiko, dan Regresi

### Dampak yang diharapkan

- Pengguna dengan akses desa/kelompok tidak lagi dapat melihat atau mengubah data di luar aksesnya.
- ADMIN tidak dapat menaikkan dirinya menjadi SUPERADMIN.
- Halaman profil tetap dapat diakses tanpa membuka pengelolaan pengguna.
- Route publik presensi lebih tahan terhadap penyalahgunaan berulang.

### Risiko regresi

- Desa-only ADMIN tidak lagi melihat kegiatan `scope=daerah` di daftar administrasi. Ini disengaja agar data scope konsisten.
- Tombol edit/hapus pada data di luar akses akan menghasilkan 403 jika ID dimanipulasi. Ini perilaku keamanan yang diharapkan.
- Central guard berbasis prefix namespace: komponen baru di namespace terbatas otomatis terlindungi; komponen baru di luar namespace harus ditambahkan manual.
- Guard `component.hydrate` berjalan pada setiap request Livewire dan menambah sedikit overhead.
- `Sistem\Pengguna\Index/Edit/ResetPassword` bergantung pada guard target di dalam komponen. Refactor di masa depan tidak boleh menghapus guard tersebut.

### Perilaku yang perlu dipantau

- `Desa\Create` masih dapat diakses ADMIN. Perlu keputusan apakah desa-scoped ADMIN boleh membuat desa baru.
- Modul `TemanPengurus`, `Infaq`, dan laporan masih role-gated, belum data-scoped per desa/kelompok.
- Route monitoring publik tetap menjadi risiko privasi sampai ada keputusan produk.

## 7. Temuan Terbuka dan Keputusan yang Dibutuhkan

| ID | Temuan | Dampak | Keputusan |
|---|---|---|---|
| P2-13 | `/monitoring/kegiatan-generus` publik | Data generus dan kehadiran dapat diakses tanpa login | Perlu keputusan produk: publik, auth, atau token terbatas |
| P2-08 | Token presensi tanpa masa berlaku | Token lama dapat dipakai terus | Perlu desain expiry/rotasi token |
| P2-11 | Hardcode `ms_daerah_id = 1` | Data kegiatan/pengguna berpotensi salah daerah | Perbaiki di phase data integrity |
| P1-02 | `TemplatePesan` gagal simpan/edit | Fitur tidak berfungsi | Perbaiki di phase fungsional |
| P2-02 | `KegiatanGenerus\Report` model/kolom salah | Komponen tidak berfungsi | Perbaiki atau hapus di phase cleanup |
| P1-07 | Parameter kurikulum scope daerah fatal | Fitur parameter gagal | Perbaiki di phase parameter |
| P0-02 | Migrasi tidak sinkron dengan DB | `migrate:fresh` berisiko | Perbaiki di phase database |

Keputusan yang masih terbuka:

1. Apakah `/monitoring/kegiatan-generus` memang boleh publik?
2. Apakah ADMIN dengan akses desa boleh membuat desa baru?
3. Apakah data scope perlu diperluas ke `TemanPengurus`, `Infaq`, dan laporan?
4. Apakah reset password self-service tetap dipertahankan dengan password default `123456`?

## 8. Rekomendasi dan Langkah Berikutnya

1. Putuskan status `/monitoring/kegiatan-generus`; jika tidak publik, tambahkan `auth` dan data scope.
2. Implementasikan masa berlaku/rotasi token presensi.
3. Perbaiki P2-11 (`ms_daerah_id`) dan P1-02 (`TemplatePesan`) di phase terpisah.
4. Tambahkan automated test authorization matrix (Pest/PHPUnit) untuk mencegah regresi.
5. Pertimbangkan migrasi central guard namespace ke Laravel Policy/Gate agar lebih eksplisit dan mudah diuji.
6. Evaluasi data scope untuk modul `TemanPengurus`, `Infaq`, dan laporan.
7. Jalankan full test suite dan regression test UI setelah perubahan otorisasi.
8. Dokumentasikan matriks akses final di README atau dokumen terpisah.
