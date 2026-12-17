# Laporan Akhir Fase 6 — Audit, Security Hardening, dan Deployment Readiness Presensi QR Generus

| Atribut | Nilai |
|---|---|
| Aplikasi | `ppg-sragen-kota` (TemanGenerus) |
| Tanggal audit | 2026-12-17 |
| Lingkup | Final audit Fase 1–5 Presensi QR Generus |
| Status | **Siap untuk go-live setelah checklist operasional terpenuhi** |
| Dokumen terkait | `docs/implementation-plan-presensi-qr.md`, `docs/panduan-operasional-presensi-qr.md` |

## 1. Ringkasan eksekutif

Fase 6 telah menyelesaikan audit keamanan, integritas database, integrasi laporan/PDF/ranking, performa, scanner, dokumentasi, dan kesiapan deployment untuk Presensi QR Generus Fase 1–5. Tidak ada fitur baru Fase 7 yang dikerjakan, tidak ada migration global yang dijalankan, dan tidak ada data presensi existing yang diubah.

Hasil utama:

- Endpoint QR terlindungi oleh `web` (CSRF sesi), `auth`, `peran:GENERUS`, `EnsureGenerusPortalAccess`, dan rate limit baru `throttle:qr-presensi` (30 permintaan/menit per akun+IP).
- Token QR terenkripsi, tervalidasi versi/id/kedaluwarsa, dan identitas peserta selalu diambil dari akun login.
- Presensi QR masuk ke riwayat, laporan, PDF, dan ranking; label verifikasi kini konsisten sebagai `QR`.
- CDN QR admin diganti library lokal `public/assets/js/qrcode.min.js`; scanner sudah memakai asset lokal.
- N+1 pada riwayat portal diperbaiki dengan eager loading relasi lokasi kegiatan; lifecycle scanner diperkuat saat stop/error.
- Test penuh: **86 lulus, 1 gagal baseline** (`ExampleTest` route `/` 302 vs 200 yang memang sesuai desain redirect autentikasi). Test Fase 5 QR: **25 lulus (83 assertion)**.
- Panduan operasional dan checklist go-live tersedia di `docs/panduan-operasional-presensi-qr.md`.

Kesiapan: siap dilanjutkan ke staging/produksi setelah konfigurasi produksi, backup, verifikasi migration bertarget, dan uji perangkat kamera nyata pada checklist operasional.

## 2. Ruang lingkup dan batasan

Termasuk:

- Audit route, middleware, otorisasi, token, CSRF, response error, rate limit, dan paparan data.
- Verifikasi skema dan data aktual `presensi_kegiatan_generus` tanpa mengubah data.
- Audit integrasi laporan, PDF, rekap, ranking, dan riwayat.
- Audit performa/N+1 pada jalur QR/portal/laporan.
- Audit scanner: HTTPS, izin kamera, lifecycle, origin/path QR, dan asset lokal.
- Hardening yang hanya menutup celah nyata.
- Dokumentasi operasional, deployment checklist, dan laporan akhir.

Tidak termasuk:

- Fase 7 atau fitur baru.
- Perubahan aturan bisnis presensi manual/kartu.
- Perubahan data presensi existing.
- Migration global atau perbaikan migration lama yang belum sinkron.
- Pengujian kamera fisik pada perangkat Android/iOS nyata (dimasukkan ke checklist go-live).

## 3. Hasil verifikasi keamanan

| Area | Temuan/verifikasi | Status |
|---|---|---|
| Autentikasi endpoint | Route `POST /generus/scan/qr` berada di group `web`; middleware `auth` + `peran:GENERUS` + `EnsureGenerusPortalAccess` | Aman |
| Tamu/role lain | Tamu `401`; Admin `403`; akun nonaktif `403 inactive_account`; tanpa relasi `403 no_generus` | Teruji |
| CSRF | Route berada di group `web` Laravel dan scanner mengirim `X-CSRF-TOKEN`; sesi expired menghasilkan `419` yang ditangani UI | Aman |
| Identitas | Controller mengambil Generus dari `$request->user()->generus()->first()`; parameter `ms_generus_id` dari request diabaikan | Teruji |
| Token | `QrPresensiTokenService` memakai `Crypt::encryptString`, memvalidasi `v`, `kid`, `exp`, kegiatan ada, dan status `aktif`; token rusak/terlalu panjang ditolak | Teruji unit |
| Input | Token wajib string, tidak kosong, maksimal 4096 karakter; array ditolak | Teruji |
| Error/internal | Respons error aman tanpa stack trace; pengecualian service tidak membocorkan detail internal; tidak ditemukan debug statement di `app` | Aman |
| Rate limit | Ditambahkan limiter `qr-presensi` 30/menit per `user identifier + IP` di `RouteServiceProvider`, dipasang di route QR | Diterapkan |
| Static QR | QR memang dapat difoto/dibagikan selama masa berlaku; bukan celah autentikasi, tetapi risiko operasional yang wajib dimitigasi | Residual terdokumentasi |
| Origin scanner | Scanner memvalidasi origin dan path QR; domain harus cocok dengan `APP_URL`/origin aplikasi | Aman dengan konfigurasi benar |
| Asset QR | CDN `qrcodejs` di halaman admin diganti local `public/assets/js/qrcode.min.js`; scanner memakai `html5-qrcode.min.js` dan `generus-qr-scanner.js` lokal | Diperbaiki |

Catatan: rate limit 30/menit dipilih sebagai pertahanan wajar untuk pemakaian satu peserta (satu scan per kegiatan/tanggal) tanpa mengganggu banyak peserta di jaringan yang sama karena kunci dasar adalah akun login, bukan hanya IP.

## 4. Hasil verifikasi database dan migration

Fakta aktual saat audit:

- Tabel: `presensi_kegiatan_generus`.
- Enum `status_hadir`: `enum('hadir','izin','alpha')`.
- Enum `verifikasi`: `enum('manual','kartu','qr')`.
- Unique index: `(ms_kegiatan_generus_id, ms_generus_id, tanggal_presensi)`; `tanggal_presensi` masih nullable.
- Jumlah baris: 278, semuanya `manual`; `null_tanggal=0`, `null_waktu=89`, `null_verifikasi=0`, orphan kegiatan/generus `0`, nilai verifikasi invalid `0`.
- Tidak ada FK eksplisit pada tabel presensi; integritas bergantung validasi aplikasi.

Migration:

- Migration baru di repo ada 5: empat migration akun/portal Generus `2026_12_16_000001` sampai `2026_12_16_000004` (tabel `ms_sequence`, kolom `username`/`ms_generus_id`/`is_active`, dan enum peran `GENERUS`) serta `database/migrations/2026_12_17_000001_extend_verifikasi_enum_qr.php`.
- Di DB lokal kelimanya sudah dijalankan bertarget dengan `--path`; backup sebelum enum QR: `C:\Users\yafae\AppData\Local\Temp\opencode\ppgsragenkota_before_qr_enum_20261217_101421.sql`. Untuk live, ikuti daftar dan urutan lengkap di `docs/panduan-operasional-presensi-qr.md` bagian 3.
- Guard migration membaca `information_schema`; karena itu `--pretend` tidak cocok untuk migration ini. Prosedur operasional menggunakan backup, eksekusi bertarget, dan verifikasi aktual.
- `migrate:status` masih menunjukkan migration lama/modul lain `Pending`; tidak dijalankan dan tidak boleh dijalankan global.

Perilaku transaksi:

- `PresensiGenerusService::catat()` memakai transaksi + `firstOrCreate()` dengan key kegiatan/Generus/tanggal.
- Duplikasi ditangani sebagai `409 duplicate`; `QueryException` duplikat (race condition) juga dipetakan ke duplikat.
- Presensi manual existing yang sudah ada tidak diubah ketika QR mencoba mencatat; tetap `manual`/status aslinya.

## 5. Hasil integrasi laporan, PDF, ranking, dan rekap

- Query laporan existing memfilter `status_hadir`, bukan `verifikasi`; presensi QR otomatis ikut terhitung.
- Ditambahkan `PresensiKegiatanGenerus::labelVerifikasi()` dan accessor `verifikasi_label`:
  - `qr` → `QR`
  - `kartu` → `Kartu`
  - `manual` → `Manual`
  - null/kosong → `-`
- Label QR diperbarui pada:
  - riwayat portal Generus dan detail riwayat;
  - presensi kartu/ranking;
  - laporan event (livewire, PDF laporan, PDF kehadiran);
  - view laporan Generus lama yang memakai pola `ucfirst`;
- View pengurus (`PresensiKegiatanPengurus`) tidak diubah karena bukan jalur Presensi QR Generus.
- Test integrasi baru memastikan presensi QR:
  - masuk ke `LaporanKegiatanEventReportService::getData()`;
  - dirender sebagai `<td>QR</td>` pada laporan PDF;
  - tampil sebagai `QR` pada `LaporanKegiatanEventAttendanceService` dan riwayat portal.

## 6. Hasil audit performa, scanner, dan UX

- N+1 riwayat portal: `GenerusPortal\Riwayat` sebelumnya hanya memuat `ms_kegiatan_generus`, sementara `lokasi_final` dapat mengakses relasi kelompok/desa/daerah. Sekarang eager load:
  - `ms_kegiatan_generus.ms_kelompok`
  - `ms_kegiatan_generus.ms_desa`
  - `ms_kegiatan_generus.ms_daerah`
- Dashboard portal sudah memuat `ms_kelompok.ms_desa` melalui trait `AuthorizesGenerusPortal`; daftar presensi terbaru hanya mengakses nama kegiatan sehingga tidak memerlukan relasi lokasi.
- Laporan event memuat relasi yang dibutuhkan; service rekap tidak memakai query per baris untuk verifikasi.
- Scanner:
  - memakai kamera belakang (`facingMode: 'environment'`);
  - memeriksa HTTPS/secure context;
  - menampilkan pesan izin kamera, kamera tidak ada, kamera terpakai, browser tidak mendukung;
  - menghentikan stream setelah sukses/keluar;
  - memakai asset lokal dan `textContent` (tidak ada injeksi HTML);
  - diperbaiki agar `scanner.clear()` dan `scanner = null` dijalankan saat stop/clear maupun saat `start()` gagal, sehingga scan ulang membuat instance baru dan tidak menyisakan elemen/stream.
- Verifikasi statis: `node --check` lulus untuk `qrcode.min.js` dan `generus-qr-scanner.js`; `php artisan view:cache` berhasil.
- Belum dilakukan uji kamera fisik Android/iOS pada sesi ini; ini menjadi item checklist go-live.

## 7. Perubahan hardening yang dilakukan

| File | Perubahan |
|---|---|
| `app/Http/Controllers/GenerusPortalController.php` | Query token halaman info scan diamankan dari tipe non-string |
| `app/Providers/RouteServiceProvider.php` | Limiter `qr-presensi` 30/menit per akun+IP |
| `routes/web.php` | Middleware `throttle:qr-presensi` pada `POST /generus/scan/qr` |
| `app/Models/PresensiKegiatanGenerus.php` | Helper label verifikasi `QR`/`Kartu`/`Manual`, accessor `verifikasi_label`, komentar fillable `qr` |
| `app/Http/Livewire/GenerusPortal/Riwayat.php` | Eager loading relasi lokasi kegiatan untuk mencegah N+1 |
| `resources/views/ADMINISTRASI/kegiatan-generus/v_index.blade.php` | Ganti CDN `qrcode.min.js` ke asset lokal |
| `public/assets/js/qrcode.min.js` | Library QR admin lokal (19.927 byte) |
| `public/assets/js/generus-qr-scanner.js` | Reset/clear scanner lebih aman saat stop dan error |
| `resources/views/GENERUS/riwayat-detail/v_index.blade.php` | Gunakan label verifikasi terpusat |
| `resources/views/livewire/generus-portal/riwayat.blade.php` | Label QR konsisten |
| `resources/views/livewire/operasional/presensi-kegiatan-kartu/index.blade.php` | Label verifikasi pada panel hasil/ranking |
| `resources/views/reports/laporan-kegiatan/event-report.blade.php` | Label verifikasi laporan PDF |
| `resources/views/reports/laporan-kegiatan/event-attendance.blade.php` | Label verifikasi PDF kehadiran |
| `resources/views/livewire/laporan-kegiatan/kegiatan-event/attendance.blade.php` | Label verifikasi laporan event |
| `resources/views/livewire/operasional/laporan-kegiatan/kegiatan-event/attendance.blade.php` | Label verifikasi laporan operasional |
| `resources/views/livewire/administrasi/kegiatan-generus/report.blade.php` | Label verifikasi laporan administrasi |
| `tests/Feature/PresensiGenerusQrPhase5Test.php` | Test integrasi laporan/QR dan label riwayat; total 25 test |
| `docs/panduan-operasional-presensi-qr.md` | Panduan operasional dan deployment |
| `docs/implementation-plan-presensi-qr.md` | Catatan status implementasi aktual Fase 6 |

## 8. Hasil pengujian dan regresi

Perintah dan hasil:

- `php artisan test --filter=PresensiGenerusQrPhase5Test`: **25 lulus (83 assertion)**.
- `php artisan test --filter=QrKegiatanAdminTest`: **7 lulus (47 assertion)**.
- `php artisan test --filter=GenerusPortalPhase3Test`: **10 lulus (54 assertion)**.
- `php artisan test` (seluruh suite): **86 lulus, 1 gagal, 391 assertion**.

Pengelompokan hasil:

1. **Lulus:** seluruh test Fase 1–5, unit token, username generator, portal, laporan event attendance, QR admin, dan test integrasi QR baru.
2. **Gagal akibat perubahan Fase 1–5:** tidak ada.
3. **Gagal baseline sebelum implementasi:** `tests/Feature/ExampleTest.php` — `GET /` menghasilkan `302`, test mengharapkan `200`.

Verifikasi baseline: `routes/web.php` memang mendesain `/` sebagai redirect guest ke login dan redirect user login sesuai role. Test `AuthGenerusPhase1Test` (`root redirects by role and guest redirects to login`) lulus. Redirect aplikasi tidak diubah hanya demi test bawaan; kegagalan ini dicatat sebagai baseline test yang usang, bukan regresi QR.

Verifikasi tambahan:

- `php -l` file PHP yang diubah: tidak ada syntax error.
- `node --check` kedua JS: tidak ada syntax error.
- `php artisan view:cache`: Blade berhasil dikompilasi.
- `php artisan route:list --name=generus.scan.qr -v`: mengonfirmasi middleware `web`, `Authenticate`, `MiddlewarePeran:GENERUS`, `EnsureGenerusPortalAccess`, dan `ThrottleRequests:qr-presensi`.

## 9. Checklist kesiapan deployment

Checklist lengkap ada di `docs/panduan-operasional-presensi-qr.md`. Ringkasan status:

- [x] Kode Fase 1–5 dan hardening Fase 6 tersedia.
- [x] Asset QR lokal tersedia (`qrcode.min.js`, `html5-qrcode.min.js`, `generus-qr-scanner.js`).
- [x] Migration enum tersedia, guarded, dan sudah tervalidasi di DB lokal setelah backup.
- [x] Backup pra-migration tersedia.
- [x] Test QR, admin QR, portal, laporan, dan regresi lulus (dengan satu baseline test lama yang dicatat).
- [x] Panduan operasional, troubleshooting, backup/restore, dan checklist go-live tersedia.
- [x] Risiko residual terdokumentasi.
- [ ] Konfigurasi produksi (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, `PRESENSI_QR_FORCE_HTTPS=true`) diterapkan di server tujuan.
- [ ] Uji scan kamera fisik Android/iOS dan uji terima end-to-end di staging/produksi dilakukan oleh operator.
- [ ] Lampiran/HTML buku panduan pengguna disosialisasikan ke pengurus dan peserta.

## 10. Risiko residual, catatan, dan rekomendasi lanjutan

- **QR statis dapat difoto/dibagikan.** QR memang satu per kegiatan; mitigasi saat ini: masa berlaku, status kegiatan, validasi peserta, dan duplikasi per peserta. Untuk kebutuhan bukti lokasi di masa depan, pertimbangkan rotasi token/GPS sebagai keputusan produk terpisah.
- **Validasi waktu hanya level tanggal.** Mengikuti perilaku existing; jendela jam kedatangan dapat ditambahkan di fase lanjutan bila disepakati.
- **Unique index memuat kolom nullable `tanggal_presensi`.** QR selalu mengisi tanggal; data lama null tanggal = 0. Perbaikan NOT NULL sebaiknya dilakukan dengan migration terpisah setelah audit data.
- **Tidak ada FK eksplisit pada tabel presensi.** Validasi aplikasi dan transaksi menjadi pengaman utama; evaluasi FK di perubahan skema terpisah.
- **Migration repo belum sinkron.** Jangan jalankan migrate global; selalu gunakan `--path` untuk 5 migration baru (4 akun/portal Generus + 1 enum QR) dan siapkan backup.
- **`--pretend` tidak cocok untuk migration guarded.** Gunakan prosedur backup → migrate bertarget → verifikasi enum/index.
- **Baseline `ExampleTest` gagal.** Perilaku redirect `/` sudah sesuai desain autentikasi; test lama dapat diselaraskan terpisah jika diinginkan.
- **Perangkat/browser nyata belum diuji dalam sesi ini.** Wajib diuji pada checklist go-live, terutama HTTPS dan izin kamera Android/iOS.
- **Referensi lama `sakit` dan route presensi publik existing.** Di luar scope QR; QR hanya menulis `hadir` dan endpoint lama tidak diubah.
- **Tidak ada Fase 7 yang dimulai.** Rekomendasi lanjutan di atas memerlukan keputusan dan fase terpisah.
