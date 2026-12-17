# Panduan Operasional Presensi QR Generus

| Atribut | Nilai |
|---|---|
| Aplikasi | `ppg-sragen-kota` (TemanGenerus) |
| Stack | Laravel 10, Livewire 2, MySQL 8.4, Bootstrap/Velzon |
| Tanggal | 2026-12-17 |
| Status | Panduan operasional untuk deployment dan penggunaan |
| Referensi | `docs/implementation-plan-presensi-qr.md`, `docs/laporan-akhir-fase-6-presensi-qr.md` |

## 1. Ringkasan dan prinsip operasional

- Presensi QR Generus memakai **satu QR per kegiatan**, bukan satu QR per peserta.
- Generus wajib login dengan akun `GENERUS` yang terhubung ke data `ms_generus`.
- Identitas peserta diambil dari akun login, bukan dari parameter yang dikirim browser.
- Presensi QR selalu menulis `status_hadir = 'hadir'` dan `verifikasi = 'qr'` ke tabel `presensi_kegiatan_generus`.
- Presensi ganda untuk kegiatan, Generus, dan tanggal yang sama ditolak; tidak ada baris kedua.
- Presensi kartu dan manual tetap berjalan seperti sebelumnya. QR tidak mengubah data lama.
- QR memakai token terenkripsi yang berisi kegiatan dan waktu kedaluwarsa. QR bukan token sekali pakai; pembatasan utama adalah validasi kegiatan, jadwal, kepesertaan, dan duplikasi presensi.
- Versi ini tidak memakai GPS dan tidak memvalidasi jam kedatangan; validasi mengikuti aturan tanggal kegiatan yang sudah ada.

## 2. Konfigurasi environment

Contoh nilai produksi yang perlu dipastikan (jangan menyalin `.env` ke repositori atau membagikannya):

```dotenv
APP_NAME="PPG Sragen Kota"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...                  # pertahankan APP_KEY yang sudah dipakai; jangan diganti sembarangan
APP_URL=https://presensi.example.id # sesuaikan domain HTTPS produksi
SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true          # aktifkan jika seluruh akses memakai HTTPS
PRESENSI_QR_FORCE_HTTPS=true
PRESENSI_QR_TTL_RUTIN_MONTHS=6
```

Catatan:

- Timezone aplikasi sudah `Asia/Jakarta` di `config/app.php`; jangan mengubahnya tanpa keputusan bisnis.
- `PRESENSI_QR_FORCE_HTTPS=true` memaksa URL QR memakai HTTPS. Di produksi jangan dinonaktifkan.
- `APP_URL` harus memakai domain yang sama dengan halaman scan. Scanner menolak QR dari origin yang tidak dikenal; ketidaksesuaian domain akan memunculkan pesan “QR bukan berasal dari aplikasi ini”.
- `APP_DEBUG=true` hanya untuk lokal. Di produksi wajib `false`.
- Setelah mengubah konfigurasi, bersihkan cache konfigurasi dan tampilan:

```bash
php artisan config:clear
php artisan view:clear
php artisan view:cache
```

Jangan menjalankan `php artisan route:cache` pada aplikasi ini karena `routes/web.php` masih memakai Closure route.

## 3. Deployment dan migration bertarget

### 3.1 Prasyarat

- Backup database sebelum perubahan skema.
- Deploy kode dan asset lokal terlebih dahulu, atau gunakan maintenance mode agar aplikasi tidak melayani request saat skema belum lengkap:
  ```bash
  php artisan down --retry=60
  ```
- Pastikan file berikut ada dan dapat diakses publik:
  - `public/assets/js/html5-qrcode.min.js`
  - `public/assets/js/qrcode.min.js`
  - `public/assets/js/generus-qr-scanner.js`
- Jangan menjalankan `php artisan migrate` global. Repositori memiliki migration lama modul lain yang belum sinkron dan di luar scope Presensi QR.

### 3.2 Daftar migration baru

Ada **5 migration baru** di repo: 4 migration akun/portal Generus (`2026_12_16_*`) dan 1 migration enum QR (`2026_12_17_*`). Jalankan hanya yang belum tercatat `Ran` di database live.

| File | Perubahan |
|---|---|
| `2026_12_16_000001_create_ms_sequence_table.php` | Membuat `ms_sequence` dan seed nilai awal dari username `GNR...` yang sudah ada |
| `2026_12_16_000002_add_username_and_generus_id_to_ms_pengguna.php` | Menambah `username` (nullable, unique), `ms_generus_id` (nullable, unique, FK ke `ms_generus`), membuat `email` nullable bila masih `NOT NULL`, dan sinkronisasi sequence |
| `2026_12_16_000003_add_is_active_to_ms_pengguna.php` | Menambah `is_active TINYINT(1) NOT NULL DEFAULT 1`; akun lama otomatis aktif |
| `2026_12_16_000004_extend_peran_enum_generus.php` | Memperluas enum `peran` dengan nilai `GENERUS` |
| `2026_12_17_000001_extend_verifikasi_enum_qr.php` | Memperluas enum `verifikasi` dengan nilai `qr` |

### 3.3 Backup

Contoh (sesuaikan path dan kredensial dengan server):

```powershell
mysqldump -u root ppgsragenkota > C:\backup\ppgsragenkota_sebelum_qr_YYYYMMDD_HHMMSS.sql
```

Di server Linux produksi, gunakan opsi yang konsisten:

```bash
mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4 \
  -u USER -p NAMA_DB > /path/backup/db_sebelum_migration_YYYYMMDD_HHMMSS.sql
```

Simpan backup di lokasi aman di luar web root dan pastikan ukuran file tidak nol. Untuk restore lokal (sesuaikan path):

```powershell
cmd /c "mysql -u root ppgsragenkota < C:\backup\ppgsragenkota_sebelum_qr_YYYYMMDD_HHMMSS.sql"
```

### 3.4 Cek skema sebelum migration

```sql
-- Engine tabel: FK membutuhkan InnoDB
SELECT TABLE_NAME, ENGINE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('ms_pengguna', 'ms_generus', 'presensi_kegiatan_generus');

-- Kolom dan tipe aktual yang relevan
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND (
    (TABLE_NAME = 'ms_pengguna' AND COLUMN_NAME IN ('peran', 'nama', 'email', 'username', 'ms_generus_id', 'is_active'))
    OR (TABLE_NAME = 'ms_generus' AND COLUMN_NAME = 'ms_generus_id')
    OR (TABLE_NAME = 'presensi_kegiatan_generus' AND COLUMN_NAME = 'verifikasi')
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- Nilai enum yang sudah ada harus tetap valid
SELECT peran, COUNT(*) AS jumlah FROM ms_pengguna GROUP BY peran;
SELECT verifikasi, COUNT(*) AS jumlah FROM presensi_kegiatan_generus GROUP BY verifikasi;

-- Cek duplikasi/orphan hanya jika kolom username atau ms_generus_id sudah ada
SELECT username, COUNT(*) AS jumlah
FROM ms_pengguna
WHERE username IS NOT NULL
GROUP BY username
HAVING COUNT(*) > 1;

SELECT ms_generus_id, COUNT(*) AS jumlah
FROM ms_pengguna
WHERE ms_generus_id IS NOT NULL
GROUP BY ms_generus_id
HAVING COUNT(*) > 1;

SELECT p.ms_pengguna_id, p.ms_generus_id
FROM ms_pengguna p
LEFT JOIN ms_generus g ON g.ms_generus_id = p.ms_generus_id
WHERE p.ms_generus_id IS NOT NULL AND g.ms_generus_id IS NULL;

SHOW INDEX FROM presensi_kegiatan_generus;
```

Prasyarat penting:

- `ms_pengguna` dan `ms_generus` harus InnoDB; `ms_generus.ms_generus_id` harus `BIGINT UNSIGNED`.
- `ms_pengguna.email` diharapkan `VARCHAR(255)` bila masih `NOT NULL`, karena migration akan mengubahnya menjadi nullable tanpa mengubah tipe.
- Semua nilai `peran` existing harus termasuk `SUPERADMIN`, `ADMIN`, atau `USER` (atau sudah `GENERUS`).
- Semua nilai `verifikasi` existing harus termasuk `manual` atau `kartu` (atau sudah `qr`).
- Nilai enum yang benar setelah implementasi:
  ```text
  ms_pengguna.peran: enum('SUPERADMIN','ADMIN','USER','GENERUS')
  presensi_kegiatan_generus.verifikasi: enum('manual','kartu','qr')
  ```
- Unique index `(ms_kegiatan_generus_id, ms_generus_id, tanggal_presensi)` harus tetap ada.

### 3.5 Jalankan migration bertarget

Aktifkan maintenance mode, lalu jalankan **satu per satu** sesuai urutan berikut. Hentikan dan perbaiki penyebabnya bila ada error sebelum melanjutkan file berikutnya.

```bash
php artisan migrate --path=database/migrations/2026_12_16_000001_create_ms_sequence_table.php --force
php artisan migrate --path=database/migrations/2026_12_16_000002_add_username_and_generus_id_to_ms_pengguna.php --force
php artisan migrate --path=database/migrations/2026_12_16_000003_add_is_active_to_ms_pengguna.php --force
php artisan migrate --path=database/migrations/2026_12_16_000004_extend_peran_enum_generus.php --force
php artisan migrate --path=database/migrations/2026_12_17_000001_extend_verifikasi_enum_qr.php --force
```

Catatan penting:

- Cek `php artisan migrate:status` lebih dahulu; jangan jalankan ulang file yang sudah `Ran`.
- Jika `verifikasi` sudah memuat `qr`, file `2026_12_17_000001` boleh dilewati; migration tersebut guarded dan akan no-op.
- Migration bersifat guarded untuk kolom/index/FK/enum. Jika migration gagal di tengah jalan, perbaiki penyebabnya lalu jalankan ulang file yang sama; bagian yang sudah ada akan dilewati.
- `--pretend` tidak dapat diandalkan karena guard membaca `information_schema` dan query tersebut tidak dieksekusi pada mode pretend. Gunakan backup, jalankan bertarget, lalu verifikasi skema aktual.
- Alter enum/FK dapat mengunci tabel; jalankan di maintenance window/staging lebih dahulu.
- `down()` pada migration `peran`, `verifikasi`, dan `email` menolak rollback bila sudah ada data `GENERUS`, presensi `qr`, atau email `NULL`. Jangan melakukan rollback destruktif setelah fitur dipakai; pulihkan dari backup bila perlu kembali ke skema lama.
- Jangan mengubah data presensi lama (`manual`/`kartu`) saat deployment.

### 3.6 Verifikasi pasca-migration

```sql
SHOW COLUMNS FROM ms_pengguna;
SHOW COLUMNS FROM presensi_kegiatan_generus;
SHOW INDEX FROM ms_pengguna;
SHOW CREATE TABLE ms_pengguna;

SELECT COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'ms_pengguna'
  AND COLUMN_NAME IN ('peran', 'username', 'ms_generus_id', 'is_active');

SELECT CONSTRAINT_NAME, CONSTRAINT_TYPE
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND TABLE_NAME = 'ms_pengguna'
  AND CONSTRAINT_NAME = 'ms_pengguna_ms_generus_id_fk';

SELECT * FROM ms_sequence WHERE name = 'generus_username';

SELECT verifikasi, COUNT(*) AS jumlah
FROM presensi_kegiatan_generus
GROUP BY verifikasi;

SELECT COUNT(*) AS null_tanggal
FROM presensi_kegiatan_generus
WHERE tanggal_presensi IS NULL;
```

Pastikan enum, kolom, unique index, foreign key, dan sequence sudah benar; jumlah data lama tidak berubah. Setelah itu:

```bash
php artisan up
php artisan config:clear
php artisan view:clear
php artisan view:cache
```

Jika produksi memakai cache konfigurasi, jalankan `php artisan config:cache` setelah `config:clear`; jangan menjalankan `route:cache`. Uji login admin lama, buat/siapkan akun Generus, lalu uji satu presensi QR di staging atau perangkat nyata sebelum diumumkan ke peserta.

## 4. Manajemen akun Generus

1. Login sebagai `SUPERADMIN` atau `ADMIN`.
2. Buka menu **Administrasi → Akun Generus**.
3. Pilih desa/kelompok bila perlu, lalu:
   - **Generate Semua Akun** untuk Generus yang belum punya akun;
   - **Generate sesuai Filter** untuk desa/kelompok tertentu;
   - **Generate Akun** pada satu Generus;
   - **Reset Password** untuk membuat password baru tanpa mengubah username, relasi, atau peran;
   - **Aktivasi/Nonaktivasi** untuk mengatur `is_active`;
   - **Ekspor Kredensial** untuk mengunduh kredensial yang baru dibuat.
4. Kredensial plaintext hanya ditampilkan/diekspor pada operasi tersebut. Jangan menyimpan file ekspor di folder publik. Jika file hilang, lakukan reset password, bukan mencari password lama dari database.
5. Username Generus berformat `GNR0001`, `GNR0002`, dan seterusnya; login Generus memakai username dan password.

Jika akun Generus nonaktif atau tidak terhubung ke `ms_generus`, portal akan menolak akses dengan pesan yang sesuai. Perbaiki status akun/relasi sebelum kegiatan.

## 5. Alur admin membuat dan menampilkan QR

1. Pastikan kegiatan sudah dibuat dan seluruh datanya benar:
   - nama, tanggal, waktu, tipe kegiatan (`sekali`/`rutin`/`khusus`);
   - scope (`daerah`/`desa`/`kelompok`);
   - jenjang usia dan target peserta;
   - status kegiatan harus **`aktif`** agar QR dapat digunakan untuk presensi.
2. Buka **Administrasi → Kegiatan Generus**, lalu buka detail kegiatan.
3. Klik **Tampilkan QR**. Panel QR menampilkan status (`QR Aktif`, `QR Kedaluwarsa`, atau kegiatan nonaktif), masa berlaku, gambar QR, URL, tombol **Perbesar**, **Cetak**, dan **Salin URL**.
4. Tampilkan QR di layar proyektor/HP pengurus atau cetak sesuai kebutuhan. QR yang sama dipakai seluruh peserta kegiatan tersebut.
5. Masa berlaku QR mengikuti aturan berikut:
   - kegiatan `sekali`: sampai akhir tanggal kegiatan;
   - kegiatan `khusus`: sampai akhir tanggal jadwal terakhir (atau tanggal kegiatan bila jadwal kosong);
   - kegiatan `rutin`: sampai akhir masa TTL bulanan (default 6 bulan, diatur `PRESENSI_QR_TTL_RUTIN_MONTHS`).
6. Jika kegiatan selesai atau QR tidak boleh dipakai lagi, ubah status kegiatan menjadi `selesai`/`draft` melalui modul kegiatan. Backend menolak QR untuk kegiatan yang tidak `aktif`.
7. Jangan mengirim gambar QR ke grup publik atau media sosial. QR bersifat statis selama masa berlakunya dan dapat difoto/disalin.

## 6. Alur Generus melakukan scan

1. Buka alamat aplikasi melalui **HTTPS** di browser modern (Chrome/Safari/Firefox terbaru).
2. Login memakai username dan password `GENERUS`.
3. Buka menu **Scan Presensi** dari dashboard portal.
4. Tekan **Mulai Scan** dan izinkan akses kamera saat browser meminta izin.
5. Arahkan kamera belakang ke QR kegiatan yang ditampilkan pengurus.
6. Setelah QR terbaca, kamera berhenti otomatis dan sistem mengirim token ke server.
7. Jika berhasil, tampil ringkasan nama kegiatan, tanggal, waktu hadir, metode `QR`, serta tautan ke dashboard/riwayat.
8. Jika sudah pernah presensi pada tanggal dan kegiatan yang sama, sistem menampilkan pesan duplikat dan tidak menambah baris.
9. Riwayat dan laporan menampilkan metode verifikasi sebagai `QR`.

## 7. Troubleshooting

### 7.1 Masalah kamera/scanner

| Gejala | Penyebab umum | Tindakan |
|---|---|---|
| Peringatan HTTPS dan tombol scan nonaktif | Halaman dibuka lewat HTTP | Gunakan URL HTTPS produksi; untuk pengembangan gunakan `localhost`/`127.0.0.1` |
| “Browser tidak mendukung akses kamera” | Browser lama atau API kamera tidak tersedia | Gunakan Chrome/Safari/Firefox modern; pastikan `html5-qrcode.min.js` termuat |
| Izin kamera ditolak | Izin situs belum diberikan | Aktifkan izin kamera di pengaturan browser, muat ulang halaman |
| Kamera tidak tersedia | Perangkat tidak memiliki kamera atau izin perangkat | Gunakan perangkat lain atau izin kamera perangkat |
| Kamera sedang digunakan aplikasi lain | Kamera dipakai aplikasi lain | Tutup aplikasi tersebut lalu coba lagi |
| “QR bukan berasal dari aplikasi ini” | Domain akses berbeda dengan `APP_URL`/origin QR | Samakan domain dan `APP_URL`; buka halaman dari domain yang benar |
| Scan tidak merespons | Kamera belum fokus atau QR terlalu kecil | Perbesar QR, dekatkan kamera, pastikan pencahayaan cukup |
| Scan ulang gagal setelah error | Session scanner perlu dibuat ulang | Tekan **Scan Ulang** atau muat ulang halaman; scanner sekarang membuat instance baru setelah dibersihkan |

### 7.2 Masalah respons backend

| Kode/HTTP | Pesan umum | Tindakan |
|---|---|---|
| `401` | Belum login | Login ulang sebagai Generus |
| `403` / `forbidden` | Bukan akun Generus | Gunakan akun Generus yang benar |
| `403` / `inactive_account` | Akun nonaktif | Aktivasi akun melalui Akun Generus |
| `403` / `no_generus` | Akun tidak terhubung ke data Generus | Hubungkan akun ke data Generus yang valid |
| `422` / `invalid_token` | QR tidak valid | Pastikan memindai QR kegiatan aplikasi ini, bukan QR lain |
| `422` / `expired` | QR kedaluwarsa | Minta pengurus menampilkan/membuat QR baru sesuai jadwal |
| `422` / `inactive` | Kegiatan tidak aktif | Pastikan status kegiatan `aktif` |
| `422` / `not_participant` | Bukan peserta kegiatan | Periksa status sambung, scope desa/kelompok, dan jenjang usia |
| `422` / `invalid_date` | Di luar jadwal kegiatan | Scan pada hari/tanggal sesuai tipe kegiatan |
| `409` / `duplicate` | Sudah presensi | Tidak perlu scan ulang; ini perilaku yang benar |
| `429` | Terlalu banyak percobaan | Tunggu satu menit; endpoint dibatasi 30 permintaan/menit per akun+IP |
| `419` | Sesi berakhir | Muat ulang halaman lalu login kembali |
| `500` / `server_error` | Gagal diproses | Periksa log Laravel dan koneksi database; jangan menampilkan detail error ke peserta |

## 8. Pemeriksaan rutin dan backup

- Sebelum kegiatan: cek status kegiatan `aktif`, target peserta, akun Generus, dan koneksi HTTPS.
- Saat kegiatan: tampilkan QR hanya di area kegiatan; pantau keluhan peserta dan log error.
- Setelah kegiatan: cek rekap/laporan/PDF, pastikan peserta QR masuk dengan status hadir dan verifikasi QR, lalu tutup kegiatan bila perlu.
- Backup database secara berkala dan sebelum perubahan skema. Uji restore di lingkungan terpisah.
- Jangan menghapus atau mengubah manual data presensi lama tanpa prosedur bisnis yang disetujui.

## 9. Checklist go-live

- [ ] Backup database terbaru tersedia dan dapat direstore.
- [ ] Kode dan asset lokal (`html5-qrcode.min.js`, `qrcode.min.js`, `generus-qr-scanner.js`) sudah ter-deploy.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan `PRESENSI_QR_FORCE_HTTPS=true`.
- [ ] `APP_KEY` produksi aman dan tidak berubah dari konfigurasi yang berlaku.
- [ ] Migration enum `verifikasi` sudah dijalankan bertarget dan enum memuat `qr`.
- [ ] Unique index presensi tetap ada; data lama `manual`/`kartu` tidak berubah.
- [ ] `php artisan config:clear` dan `php artisan view:cache` sudah dijalankan.
- [ ] Akun Admin sudah dapat membuka detail kegiatan dan menampilkan QR.
- [ ] Akun Generus contoh sudah dapat login dan scan QR melalui HTTPS di perangkat Android/iOS.
- [ ] Uji kasus: QR valid berhasil, scan kedua duplikat, di luar jadwal ditolak, akun nonaktif ditolak, peserta di luar scope ditolak.
- [ ] Riwayat portal dan laporan/PDF menampilkan QR dengan benar.
- [ ] Presensi kartu dan manual tetap berfungsi (regresi singkat).
- [ ] Seluruh peserta mendapat instruksi untuk tidak membagikan foto/tautan QR.

## 10. Risiko residual dan rekomendasi

| Risiko | Dampak | Mitigasi saat ini | Rekomendasi lanjutan |
|---|---|---|---|
| QR difoto/dibagikan | Orang di luar lokasi dapat scan selama token valid | QR hanya ditampilkan saat kegiatan, masa berlaku terbatas, status kegiatan, validasi peserta, dan duplikasi per peserta | Pertimbangkan token rotasi/GPS bila kebijakan membutuhkan bukti lokasi |
| Validasi hanya level tanggal | Peserta dapat scan di luar jam kegiatan pada tanggal yang sama | Mengikuti perilaku presensi existing | Tambahkan jendela waktu bila disepakati |
| QR bukan sekali pakai | Satu token dipakai banyak peserta (memang tujuan) | Satu baris per peserta/tanggal + unique index | Jangan menampilkan QR di kanal publik |
| Unique index memuat `tanggal_presensi` nullable | Baris lama bertanggal null tidak dicegah oleh unique index | QR selalu mengisi `tanggal_presensi`; data aktual null tanggal = 0 saat audit | Pertimbangkan migration NOT NULL terpisah setelah data dibersihkan |
| Tidak ada FK eksplisit pada tabel presensi | Integritas bergantung aplikasi | Validasi service dan transaksi aplikasi | Evaluasi FK di perubahan skema terpisah |
| Migration lama masih pending | Menjalankan migrate global berisiko | Hanya migration QR yang dijalankan bertarget | Rapikan migration repo pada fase terpisah |
| Library QR lokal perlu pembaruan | Versi lama/kerentanan library | Asset lokal, tidak bergantung CDN | Tinjau versi library secara berkala dan uji ulang scanner |
| Perangkat/browser pengguna beragam | Kamera gagal pada sebagian perangkat | Pesan error dan fallback browser modern | Uji perangkat nyata sebelum kegiatan besar |
| `sakit` pada referensi lama tidak ada di enum aktual | Kode lama yang memakai `sakit` tidak konsisten | QR hanya menulis `hadir` | Perbaiki terpisah di luar scope QR |
