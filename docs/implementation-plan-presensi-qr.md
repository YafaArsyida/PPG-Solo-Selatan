# Technical Implementation Plan — Presensi QR TemanGenerus

| Atribut | Nilai |
|---|---|
| Proyek | TemanGenerus (`C:\laragon\www\ppg-sragen-kota`) |
| Dokumen | Rencana implementasi teknis final Presensi QR berbasis akun Generus |
| Basis | `docs/audit-temangenerus.md`, laporan audit Presensi QR, dan keputusan desain final |
| Stack aktual | Laravel `^10.10`, Livewire `^2.0`, MySQL, Bootstrap/Velzon, Maatwebsite Excel |
| Status dokumen | Final — rencana disetujui (belum ada perubahan kode/migration/DB) |
| Revisi | v2 — finalisasi keputusan teknis & ketertelusuran tugas |
| Prinsip | Satu sumber kehadiran `presensi_kegiatan_generus`; kartu & manual tetap berjalan |

> **Status implementasi aktual (Fase 6, 2026-12-17):** Implementasi Fase 1–5 telah selesai, migration enum `verifikasi` sudah dijalankan bertarget setelah backup, dan Fase 6 telah melakukan audit serta hardening. Panduan operasional ada di `docs/panduan-operasional-presensi-qr.md`; laporan audit akhir ada di `docs/laporan-akhir-fase-6-presensi-qr.md`. Status historis “belum ada perubahan kode/migration/DB” pada tabel di atas tidak berlaku lagi.

---

## 1. Arsitektur Final

### 1.1 Ringkasan

- Tetap **satu guard** `web` dan **satu model auth** `App\Models\User` (`ms_pengguna`).
- Tambah peran `GENERUS` pada `ms_pengguna.peran`.
- Tambah relasi 1:1 akun → Generus melalui `ms_pengguna.ms_generus_id` (nullable, unique).
- Tambah `ms_pengguna.username` (nullable, unique) untuk login Generus.
- Admin tetap login dengan **email + password**; Generus login dengan **username + password**.
- Portal Generus memakai prefix route `/generus` dengan middleware `auth` + `peran:GENERUS`.
- Presensi QR **tidak** membuat tabel baru; menulis ke `presensi_kegiatan_generus` dengan `verifikasi = 'qr'`.
- QR berisi **signed/encrypted token** yang mengidentifikasi `ms_kegiatan_generus_id`; identitas Generus diambil dari akun login.
- Validasi kegiatan dan tanggal memakai mekanisme existing; hanya `status = 'aktif'` yang boleh menerima presensi.
- Presensi kartu dan manual tetap dipertahankan; refactor ke service bersama dilakukan setelah pengujian regresi.

### 1.2 Alur besar

```text
Admin
  └─ Kelola akun Generus (generate massal, reset, aktivasi, ekspor kredensial)
  └─ Detail kegiatan → generate QR (signed token berisi ms_kegiatan_generus_id)

Generus
  └─ Login username + password
  └─ Dashboard / Profil / Riwayat
  └─ Scan QR (kamera belakang) → kirim token ke backend
        └─ Validasi token, status kegiatan, tanggal, kepesertaan
        └─ PresensiGenerusService::catat(..., 'qr')
              └─ INSERT presensi_kegiatan_generus (status_hadir='hadir', verifikasi='qr')
```

### 1.3 Batasan yang dipertahankan

- Tidak ada guard/provider/tabel akun baru.
- Tidak ada tabel presensi baru.
- Tidak mengubah perilaku presensi kartu/manual.
- Tidak mengubah query/laporan existing kecuali penambahan metode `qr` pada data.
- Tidak mewajibkan GPS pada versi pertama.

---

## 2. Rancangan Database

### 2.1 Tipe data aktual yang menjadi acuan

| Tabel | Primary Key | Tipe |
|---|---|---|
| `ms_pengguna` | `ms_pengguna_id` | `BIGINT UNSIGNED AUTO_INCREMENT` |
| `ms_generus` | `ms_generus_id` | `BIGINT UNSIGNED AUTO_INCREMENT` |
| `ms_kegiatan_generus` | `ms_kegiatan_generus_id` | `BIGINT UNSIGNED AUTO_INCREMENT` |
| `presensi_kegiatan_generus` | `presensi_kegiatan_generus_id` | `BIGINT UNSIGNED AUTO_INCREMENT` |

FK baru harus memakai `BIGINT UNSIGNED` agar cocok dengan PK aktual.

### 2.2 Perubahan yang dibutuhkan

#### A. Enum peran

```sql
ALTER TABLE ms_pengguna
  MODIFY peran ENUM('SUPERADMIN','ADMIN','USER','GENERUS')
  DEFAULT 'ADMIN';
```

- Nilai `GENERUS` hanya diberikan lewat modul kelola akun, bukan lewat form pengguna admin biasa.
- Form `Sistem\Pengguna\Create/Edit` tetap membatasi `SUPERADMIN|ADMIN|USER` agar tidak ada akun `GENERUS` tanpa `ms_generus_id`.

#### B. Kolom username

```sql
ALTER TABLE ms_pengguna
  ADD username VARCHAR(50) NULL AFTER nama;

ALTER TABLE ms_pengguna
  ADD UNIQUE ms_pengguna_username_unique (username);
```

- Admin: `username = NULL`.
- Generus: `username` format `GNR0001`, `GNR0002`, dst.
- Collation `utf8mb4_unicode_ci` membuat pencarian username case-insensitive; generator selalu uppercase.

#### C. Relasi akun → Generus

```sql
ALTER TABLE ms_pengguna
  ADD ms_generus_id BIGINT UNSIGNED NULL AFTER peran;

ALTER TABLE ms_pengguna
  ADD UNIQUE ms_pengguna_ms_generus_id_unique (ms_generus_id);

ALTER TABLE ms_pengguna
  ADD CONSTRAINT ms_pengguna_ms_generus_id_fk
  FOREIGN KEY (ms_generus_id)
  REFERENCES ms_generus(ms_generus_id)
  ON DELETE SET NULL
  ON UPDATE CASCADE;
```

- Nullable + unique: banyak `NULL` diperbolehkan MySQL; satu Generus hanya boleh punya satu akun.
- Tidak menggandakan data Generus; akun hanya menyimpan pointer.
- `ON DELETE SET NULL` aman karena `ms_generus` memakai soft delete, bukan hard delete.

#### D. Status aktivasi akun

Aktivasi/nonaktivasi membutuhkan kolom status karena `User` **tidak** memakai trait `SoftDeletes` walau tabel punya `deleted_at`. Mengandalkan `deleted_at` akan mengubah perilaku auth dan berisiko.

```sql
ALTER TABLE ms_pengguna
  ADD is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER ms_generus_id;
```

- Login menolak `is_active = 0`.
- Middleware portal juga menolak `is_active = 0`.
- Ini adalah **tambahan yang diperlukan untuk memenuhi tugas manajemen akun**; tidak bertentangan dengan keputusan, tetapi perlu disetujui sebagai perubahan skema.

#### E. Email nullable untuk Generus

`ms_pengguna.email` saat ini `NOT NULL UNIQUE`, sedangkan Generus hanya punya username.

```sql
ALTER TABLE ms_pengguna
  MODIFY email VARCHAR(255) NULL;
```

- Unique index tetap dipertahankan; MySQL memperbolehkan banyak `NULL`.
- Admin tetap wajib email (validasi aplikasi).
- Alternatif tanpa mengubah nullability: isi email sintetis `{username}@generus.local`. **Tidak direkomendasikan** karena mengotori data dan membuka jalur login email palsu.

#### F. Enum verifikasi presensi

```sql
ALTER TABLE presensi_kegiatan_generus
  MODIFY verifikasi ENUM('manual','kartu','qr') DEFAULT 'manual';
```

- Tidak mengubah data existing (`manual`/`kartu` tetap valid).
- Hanya `qr` untuk presensi via scan.

#### G. Index riwayat

```sql
ALTER TABLE presensi_kegiatan_generus
  ADD INDEX presensi_generus_riwayat_index (ms_generus_id, tanggal_presensi);
```

- Mempercepat riwayat portal per Generus.
- Unique existing `(ms_kegiatan_generus_id, ms_generus_id, tanggal_presensi)` tetap menjadi pengaman utama presensi ganda.

#### H. Tabel sequence username

```sql
CREATE TABLE ms_sequence (
  ms_sequence_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  value BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY ms_sequence_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO ms_sequence (name, value) VALUES ('generus_username', 0);
```

- Bukan tabel akun; hanya counter.
- Nilai awal dihitung sekali dari `MAX` suffix username existing (jika ada), bukan `COUNT(*)`.

### 2.3 Hal yang tidak diubah

- `ms_generus` tidak ditambah kolom akun.
- `presensi_kegiatan_generus` tidak dipecah/diduplikasi.
- Tidak ada perubahan pada `ms_akses_pengguna` untuk Generus (Generus tidak memakai scope admin).
- `ms_pengguna.nama` tetap `NOT NULL`; untuk akun Generus diisi `username` (bukan salinan nama Generus) agar tidak menduplikasi data master. Nama tampilan portal diambil dari `$user->generus->nama_generus`.

---

## 3. Strategi Migration Bertarget

### 3.1 Kondisi aktual

- Tabel `migrations` hanya mencatat migration sampai `2026_01_15_165738_create_daerahs_table`.
- Tabel seperti `ms_kegiatan_generus`, `presensi_kegiatan_generus`, `ms_kegiatan_pengurus`, `presensi_kegiatan_pengurus`, `tr_infaq` tidak berasal dari migration yang tercatat.
- `php artisan migrate` global akan mencoba migration pending lama dan berpotensi gagal/duplikat.
- Doctrine DBAL tidak terpasang, sehingga perubahan enum sebaiknya memakai `DB::statement`.

### 3.2 Aturan wajib

1. **Jangan** menjalankan `php artisan migrate`, `migrate:fresh`, atau `migrate:refresh`.
2. **Jangan** mengubah migration lama.
3. Buat migration baru dengan timestamp setelah seluruh migration existing.
4. Jalankan per file dengan `--path`:

   ```bash
   php artisan migrate --path=database/migrations/xxxx_add_username_and_generus_id_to_ms_pengguna.php --pretend
   php artisan migrate --path=database/migrations/xxxx_add_username_and_generus_id_to_ms_pengguna.php
   ```

5. Setiap migration baru harus **idempotent/guarded**:
   - Cek `Schema::hasTable`, `Schema::hasColumn`, dan `information_schema` sebelum `ALTER`.
   - Untuk enum, cek nilai enum existing via `information_schema.COLUMNS.COLUMN_TYPE` sebelum `MODIFY`.
   - Jangan memakai `->change()` yang membutuhkan DBAL; gunakan `DB::statement`.
6. Backup database sebelum eksekusi pertama di staging.
7. Uji di salinan database produksi, bukan langsung di produksi.
8. `down()` harus memulihkan skema, tetapi **jangan** dijalankan jika sudah ada data `GENERUS`/`qr`; dokumentasikan langkah konversi data terlebih dahulu.

### 3.3 Urutan migration yang direncanakan

| No | Nama migration (contoh) | Isi |
|---|---|---|
| 1 | `xxxx_01_create_ms_sequence_table.php` | Buat `ms_sequence`, seed `generus_username` dari `MAX` suffix (bukan COUNT) |
| 2 | `xxxx_02_add_username_and_generus_id_to_ms_pengguna.php` | `username`, `ms_generus_id`, unique index, FK, `email` nullable |
| 3 | `xxxx_03_add_is_active_to_ms_pengguna.php` | Kolom `is_active` |
| 4 | `xxxx_04_extend_peran_enum_generus.php` | `ALTER` enum peran (guarded) |
| 5 | `xxxx_05_extend_verifikasi_enum_qr.php` | `ALTER` enum `verifikasi` (guarded) |
| 6 | `xxxx_06_add_presensi_history_index.php` | Index `(ms_generus_id, tanggal_presensi)` |

Catatan: penggabungan beberapa perubahan ke satu migration diperbolehkan, tetapi pemisahan memudahkan rollback bertarget.

### 3.4 Rollback

- Urutan rollback kebalikan dari urutan eksekusi.
- Sebelum rollback enum, pastikan tidak ada baris `peran='GENERUS'` atau `verifikasi='qr'`; jika ada, konversi/backup terlebih dahulu.
- FK di-drop sebelum kolom.

---

## 4. Rancangan Autentikasi

### 4.1 Model dan kolom

`App\Models\User`:

- Tambah `username`, `ms_generus_id`, `is_active` ke `$fillable`.
- Tambah cast `is_active => boolean`.
- Tambah `isGenerus(): bool` (`$this->peran === 'GENERUS'`).
- Tambah relasi `generus()` (`belongsTo(Generus::class, 'ms_generus_id', 'ms_generus_id')`).
- Tambah helper `hasGenerusAccount(): bool`.
- `$casts` existing sudah memuat `'password' => 'hashed'`; penulisan password plaintext otomatis di-hash, dan `Hash::make()` tidak akan double-hash.

`App\Models\Generus`:

- Tambah relasi `pengguna()` (`hasOne(User::class, 'ms_generus_id', 'ms_generus_id')`).
- Relasi existing `ms_kelompok()`, `presensi_kegiatan_generus()`, scope `sambung`, dan `SoftDeletes` tidak diubah.

### 4.2 Strategi login username/email tanpa merusak LoginController

Prinsip: **satu form login**, dua jenis identitas, tetap memakai `Auth::attempt` dan alur `current_session` existing. Perubahan bersifat aditif dan tidak mengubah perilaku login Admin.

Kondisi aktual yang menjadi acuan:

- `LoginController@authenticate` memvalidasi field `email` (`required`) lalu `Auth::attempt($credentials)`.
- View `resources/views/login/v_index.blade.php` sudah memakai `input type="text" name="email"` dengan label **Email / Username**, sehingga **tidak wajib diubah**.
- Setelah sukses, controller menangani `current_session`, `session()->regenerate()`, lalu redirect `kantin` → `smartCanteen.dashboard`, selain itu `dashboard.index`.

Strategi (backward-compatible):

1. Tetap membaca field `email`; tambahkan fallback `login` untuk kompatibilitas view baru:
   ```php
   $identifier = trim((string) ($request->input('email') ?? $request->input('login')));
   ```
2. Validasi: identifier wajib tidak kosong, `password` wajib. Jangan memakai aturan format `email` agar username lolos.
3. Tentukan kredensial:
   - Jika `filter_var($identifier, FILTER_VALIDATE_EMAIL)` → `Auth::attempt(['email' => $identifier, 'password' => ...])`.
   - Selain itu → `Auth::attempt(['username' => strtoupper($identifier), 'password' => ...])`.
4. Satu identifier hanya dipetakan ke satu kolom; jangan mencoba cabang lain secara otomatis saat gagal.
5. Setelah sukses:
   - Tolak `is_active === false` → `Auth::logout()` + pesan `loginError`.
   - Pertahankan logika `current_session` dan `session()->regenerate()` existing.
6. Redirect peran:
   - `GENERUS` → `generus.dashboard`.
   - `kantin` (legacy) → `smartCanteen.dashboard` (existing).
   - lainnya → `dashboard.index` (existing).

Catatan kompatibilitas:

- Admin yang mengetik email tetap terdeteksi sebagai email → perilaku identik.
- Tidak ada perubahan pada `config/auth.php`, provider, atau signature `Auth::attempt`.
- Username dinormalisasi uppercase agar konsisten dengan collation `utf8mb4_unicode_ci` dan generator.
- Perubahan view bersifat opsional: cukup pastikan label tetap **Email / Username** (sudah terpenuhi).

### 4.3 Middleware dan redirect

- `MiddlewarePeran` tidak perlu diubah; sudah menerima daftar role dinamis dan `abort(403)` bila tidak cocok.
- Route root `/` sudah bernama `home`; tambahkan cabang role:
  ```php
  if (!auth()->check()) return redirect()->route('login.index');
  if (auth()->user()->peran === 'GENERUS') return redirect()->route('generus.dashboard');
  return redirect()->route('dashboard.index');
  ```
- `/dashboard` saat ini hanya berada di dalam grup `auth`; beri `peran:SUPERADMIN,ADMIN` agar Generus tidak masuk.
- `/sistem/profil-pengguna` saat ini hanya berada di dalam grup `auth`; beri `peran:SUPERADMIN,ADMIN`. Generus memakai `generus.profil`.
- `RedirectIfAuthenticated` memakai `RouteServiceProvider::HOME = '/home'`, padahal route root berada di `/` (nama `home`), sehingga `/home` 404. Perbaiki dengan redirect sadar-role ke route `home` (`/`) atau langsung ke dashboard sesuai peran.
- `USER` (0 baris saat audit) tidak diberi akses portal Generus.

### 4.4 Proteksi Livewire

`AppServiceProvider` guard namespace:

- Tambah `App\Http\Livewire\GenerusPortal\` → `['GENERUS']`.
- `App\Http\Livewire\Administrasi\AkunGenerus\` otomatis tercakup prefix `Administrasi\` → `['SUPERADMIN','ADMIN']`.
- Pastikan komponen publik `App\Http\Livewire\Operasional\` tetap tidak terdaftar sebagai terlarang (perilaku existing), tetapi komponen QR baru **tidak** ditaruh di namespace publik.

### 4.5 Layout portal

- Layout baru `resources/views/GENERUS/v_template.blade.php` (mobile-first, Velzon Modern Bootstrap).
- Tanpa sidebar admin.
- Header menampilkan nama Generus dari relasi `$user->generus->nama_generus`, username, dan tombol logout.
- Navigasi bawah/atas: Dashboard, Scan, Riwayat, Profil.

### 4.6 Matriks akses

| Aktor | Login | Dashboard admin | Portal Generus | Kelola akun | Presensi publik token |
|---|---|---|---|---|---|
| SUPERADMIN | email | ya | tidak | ya | ya (existing) |
| ADMIN | email | ya | tidak | ya | ya (existing) |
| USER | email | tidak (dibatasi) | tidak | tidak | ya (existing) |
| GENERUS | username | tidak | ya | tidak | tidak (arahkan ke portal) |

Catatan: role `USER` saat ini tidak memiliki data (0 baris). Pembatasan `/dashboard` ke `SUPERADMIN,ADMIN` perlu dikonfirmasi agar tidak memutus alur `USER` lama, meskipun secara audit `USER` tidak seharusnya masuk admin.

---

## 5. Rancangan Halaman dan Route

### 5.1 Route

| Method | URI | Name | Middleware | Handler |
|---|---|---|---|---|
| GET | `/login` | `login.index` | `guest` | `LoginController@index` |
| POST | `/login` | `login.authenticate` | — | `LoginController@authenticate` |
| POST | `/logout` | `logout` | `auth` | `LoginController@logOut` |
| GET | `/generus/dashboard` | `generus.dashboard` | `auth`, `peran:GENERUS` | `GenerusPortalController@dashboard` |
| GET | `/generus/profil` | `generus.profil` | `auth`, `peran:GENERUS` | `GenerusPortalController@profil` |
| GET | `/generus/scan` | `generus.scan` | `auth`, `peran:GENERUS` | `GenerusPortalController@scan` |
| GET | `/generus/riwayat` | `generus.riwayat` | `auth`, `peran:GENERUS` | `GenerusPortalController@riwayat` |
| GET | `/administrasi/akun-generus` | `administrasi.akun-generus` | `auth`, `peran:SUPERADMIN,ADMIN` | `AkunGenerusController@index` |

Route publik existing tidak diubah:

- `GET /operasional/presensi-kegiatan-kartu/{token}` (throttle `presensi`)
- `GET /operasional/presensi-kegiatan/{token}` (throttle `presensi`)

### 5.2 Halaman Admin — Kelola Akun Generus

Komponen: `App\Http\Livewire\Administrasi\AkunGenerus\Index`.

Fitur:

- Daftar Generus dengan kolom: nama, kelompok, desa, status Generus, username, status akun, aksi.
- Filter: desa, kelompok, status akun (`semua | sudah | belum`), pencarian nama.
- Tombol:
  - `Generate Akun (filter)` — hanya Generus pada filter yang belum punya akun.
  - `Generate Akun (pilih)` — checkbox.
  - `Reset Password` per akun.
  - `Aktivasi` / `Nonaktivasi` per akun.
  - `Ekspor Kredensial Awal` (Excel) setelah generate/reset.
- Query dasar: `ms_generus` left join `ms_pengguna` on `ms_generus_id`; tidak menyalin data.
- Hanya `status_generus = 'sambung'`? **Keputusan:** tampilkan semua, tetapi default filter akun; generate default hanya `sambung` (dapat dikonfigurasi). Dokumen menandai ini sebagai opsi konfirmasi.

### 5.3 Halaman Portal Generus

- **Login**: form `Email / Username` + password; pesan error; redirect role.
- **Dashboard**: sapaan, nama/kelompok, ringkasan kehadiran pribadi (bulan ini), tombol Scan.
- **Profil**: nama, username, kelompok, desa, telepon (read-only).
- **Scan**: area kamera, tombol mulai/berhenti, status izin kamera, hasil scan (berhasil/duplikat/tidak berhak/di luar jadwal).
- **Riwayat**: tabel presensi pribadi (tanggal, kegiatan, status, metode, waktu).
- **Logout**: POST `/logout`.

Semua query portal difilter `ms_generus_id = auth()->user()->ms_generus_id`.

---

## 6. Rancangan Service dan Komponen

### 6.1 `App\Services\UsernameGenerator`

- Format: `GNR` + `str_pad($n, 4, '0', STR_PAD_LEFT)`; jika `$n >= 10000` tetap `GNR10000` (unik).
- Sumber nomor: tabel `ms_sequence` (`name='generus_username'`), **bukan** `COUNT(*)`.
- Ambil nomor secara atomik:

  ```sql
  UPDATE ms_sequence
  SET value = LAST_INSERT_ID(value + :n)
  WHERE name = 'generus_username';

  SELECT LAST_INSERT_ID();
  ```

  `LAST_INSERT_ID(expr)` bersifat per-koneksi dan atomik. Untuk bulk, pesan blok `:n` sekaligus lalu hitung rentang.
- Alternatif: `SELECT value ... FOR UPDATE` di dalam transaksi.
- Pengaman akhir: unique index `ms_pengguna.username` + retry 3–5 kali jika terjadi duplicate key.
- Inisialisasi awal: `MAX(CAST(SUBSTRING(username,4) AS UNSIGNED))` dari data existing, dijalankan sekali saat migration/seed, bukan setiap generate.
- Gap nomor diperbolehkan (jika transaksi gagal); yang penting tidak duplikat.

### 6.2 `App\Services\KredensialGenerator`

- Password acak: `Str::random(10)` atau `Str::password(12)`; pastikan mengandung huruf/angka.
- Simpan `Hash::make($password)`.
- Model `User` sudah memakai cast `'password' => 'hashed'`; `Hash::make()` aman (tidak double-hash) dan penugasan plaintext langsung ke atribut `password` juga otomatis di-hash.
- Kembalikan plaintext hanya ke pemanggil untuk ditampilkan/ekspor; **jangan** disimpan di DB/log.
- Reset password menghasilkan password acak baru; plaintext ditampilkan sekali/ekspor.

### 6.3 `App\Services\PresensiGenerusService`

Buat **sebelum** mengubah kartu/manual. QR memakai service ini; kartu/manual tetap memakai kode lama sampai fase refactor opsional.

Method inti:

```php
public function catat(
    KegiatanGenerus $kegiatan,
    Generus $generus,
    string $metode, // manual|kartu|qr
    ?CarbonInterface $waktu = null
): PresensiResult;
```

Tahapan:

1. Pastikan `$kegiatan->status === 'aktif'`.
2. Validasi tanggal memakai logika existing (`sekali` tanggal, `rutin` hari, `khusus` jadwal).
3. Validasi kepesertaan: `status_generus='sambung'`, scope desa/kelompok, jenjang usia.
4. Transaksi DB.
5. `firstOrCreate` dengan kunci `(ms_kegiatan_generus_id, ms_generus_id, tanggal_presensi)`.
6. Tangkap `QueryException` duplicate (SQLSTATE 23000) → hasil `duplicate`.
7. Isi `waktu_hadir=now()`, `status_hadir='hadir'`, `verifikasi=$metode`, snapshot `lokasi_final`.
8. Kembalikan `PresensiResult` terstruktur (`created|duplicate|inactive|invalid_date|not_participant`).

Catatan: untuk QR hanya `hadir`. `izin`/`sakit` tidak dibuat lewat QR.

### 6.4 `App\Services\QrPresensiTokenService`

- `generate(KegiatanGenerus $kegiatan, ?CarbonInterface $expiresAt = null): string`
- `decode(string $token): array` → `['v'=>1,'kid'=>int,'exp'=>int]`
- `validate(string $token): KegiatanGenerus` → melempar `InvalidQrTokenException` / `ExpiredQrTokenException`.

Desain token:

```php
$payload = json_encode([
    'v' => 1,
    'kid' => $kegiatan->ms_kegiatan_generus_id,
    'exp' => $expiresAt->timestamp,
]);

$token = Crypt::encryptString($payload); // integrity + confidentiality (APP_KEY)
```

- `Crypt::decryptString` + validasi `kid` ada dan `exp` belum lewat.
- Jangan pernah mempercayai `kid` dari request tanpa verifikasi token.
- Alternatif: `URL::temporarySignedRoute`, tetapi `Crypt` lebih tahan terhadap perbedaan host/proxy.

Kebijakan kedaluwarsa (usulan, dapat dikonfigurasi):

- `sekali`: akhir hari `tanggal`.
- `khusus`: akhir hari tanggal jadwal terakhir.
- `rutin`: `now()->addMonths(6)` atau akhir tahun; token dapat diregenerasi.
- Validasi utama tetap `status='aktif'` + validasi tanggal existing.

### 6.5 Generator QR (tampilan)

- Token dibuat server-side, ditampilkan di detail kegiatan admin.
- Opsi render:
  1. **Client-side** `qrcode` (CDN) di modal detail — paling sedikit dependensi.
  2. **Server-side** `bacon/bacon-qr-code` (pure PHP) untuk cetak massal.
- Rekomendasi v1: client-side untuk tampilan + tombol cetak; tambahkan server-side bila kebutuhan cetak massal muncul.
- Token ditampilkan bersama tombol salin dan tombol cetak.

### 6.6 Scanner JavaScript

- Library: `html5-qrcode` (CDN/local `public/assets`) atau `@zxing/browser`.
- Konfigurasi:
  - `facingMode: { ideal: 'environment' }` (kamera belakang).
  - Container `wire:ignore` agar tidak di-render ulang Livewire.
  - Tombol mulai/berhenti; hentikan kamera `stop()` setelah decode.
  - Flag `processing` untuk mencegah request berulang.
  - Kirim hasil via `@this.call('scanQr', token)` atau `Livewire.emit('qrScanned', token)`.
  - Tangani izin kamera ditolak, HTTPS, dan browser tidak mendukung.
- Wajib HTTPS (kecuali `localhost`).

### 6.7 Komponen Livewire portal

- `GenerusPortal\Dashboard`: ringkasan pribadi.
- `GenerusPortal\Profil`: data read-only.
- `GenerusPortal\Scan`: state scanner, `scanQr($token)`, feedback.
- `GenerusPortal\Riwayat`: pagination presensi pribadi.
- `Administrasi\AkunGenerus\Index`: filter, generate, reset, aktivasi, ekspor.

Semua komponen portal memakai `auth()->user()->ms_generus_id`; tidak menerima `ms_generus_id` dari request.

---

## 7. Daftar File yang Dibuat/Dubah

### 7.1 Dibuat

**Migration (bertarget, belum dijalankan pada tahap ini)**

- `database/migrations/xxxx_01_create_ms_sequence_table.php`
- `database/migrations/xxxx_02_add_username_and_generus_id_to_ms_pengguna.php`
- `database/migrations/xxxx_03_add_is_active_to_ms_pengguna.php`
- `database/migrations/xxxx_04_extend_peran_enum_generus.php`
- `database/migrations/xxxx_05_extend_verifikasi_enum_qr.php`
- `database/migrations/xxxx_06_add_presensi_history_index.php`

**Service / support**

- `app/Services/UsernameGenerator.php`
- `app/Services/KredensialGenerator.php`
- `app/Services/PresensiGenerusService.php`
- `app/Services/QrPresensiTokenService.php`
- `app/Support/PresensiResult.php`
- `app/Exceptions/InvalidQrTokenException.php`
- `app/Exceptions/ExpiredQrTokenException.php`
- `config/presensi.php` (TTL QR, opsi generate)

**Controller**

- `app/Http/Controllers/GenerusPortalController.php`
- `app/Http/Controllers/AkunGenerusController.php`

**Livewire**

- `app/Http/Livewire/GenerusPortal/Dashboard.php`
- `app/Http/Livewire/GenerusPortal/Profil.php`
- `app/Http/Livewire/GenerusPortal/Scan.php`
- `app/Http/Livewire/GenerusPortal/Riwayat.php`
- `app/Http/Livewire/Administrasi/AkunGenerus/Index.php`

**Export**

- `app/Exports/KredensialGenerusExport.php`

**View**

- `resources/views/GENERUS/v_template.blade.php`
- `resources/views/GENERUS/dashboard.blade.php`
- `resources/views/GENERUS/profil.blade.php`
- `resources/views/GENERUS/scan.blade.php`
- `resources/views/GENERUS/riwayat.blade.php`
- `resources/views/livewire/generus-portal/dashboard.blade.php`
- `resources/views/livewire/generus-portal/profil.blade.php`
- `resources/views/livewire/generus-portal/scan.blade.php`
- `resources/views/livewire/generus-portal/riwayat.blade.php`
- `resources/views/livewire/administrasi/akun-generus/index.blade.php`

**Aset**

- `public/assets/js/generus-qr-scanner.js` (jika tidak memakai CDN langsung)

**Test**

- `tests/Feature/AuthGenerusTest.php`
- `tests/Feature/AkunGenerusTest.php`
- `tests/Feature/PresensiQrTest.php`
- `tests/Feature/PresensiRegresiTest.php`
- `tests/Unit/QrPresensiTokenServiceTest.php`
- `tests/Unit/UsernameGeneratorTest.php`

### 7.2 Diubah

- `app/Models/User.php` — fillable, cast, `isGenerus()`, `generus()`, `hasGenerusAccount()`.
- `app/Models/Generus.php` — `pengguna()`.
- `app/Http/Controllers/LoginController.php` — identifier email/username, cek `is_active`, redirect role.
- `routes/web.php` — grup portal, proteksi dashboard/profil admin, redirect root.
- `app/Providers/AppServiceProvider.php` — guard namespace `GenerusPortal`.
- `app/Providers/AuthServiceProvider.php` — gate portal opsional.
- `app/Http/Middleware/RedirectIfAuthenticated.php` — perbaiki redirect `/home` → root sadar-role.
- `resources/views/login/v_index.blade.php` — field `Email / Username`.
- `app/Http/Livewire/Administrasi/KegiatanGenerus/Detail.php` — generate token QR.
- `resources/views/livewire/administrasi/kegiatan-generus/detail.blade.php` — panel QR.
- `resources/views/template_machine/v_sidebar.blade.php` — menu Akun Generus (admin).
- `app/Http/Livewire/Operasional/PresensiKegiatanKartu/Index.php` — **opsional, fase refactor** ke service.
- `app/Http/Livewire/Operasional/PresensiKegiatan/Index.php` — **opsional, fase refactor** ke service.

### 7.3 Tidak diubah

- `config/auth.php` (tetap guard `web`).
- Tabel presensi/laporan existing.
- Komponen laporan rutin/khusus/event.
- Form `Sistem\Pengguna\Create/Edit` tetap `Rule::in(['SUPERADMIN','ADMIN','USER'])` agar tidak membuat `GENERUS` tanpa relasi.

---

## 8. Urutan Implementasi

### Fase 0 — Persiapan

- Backup DB staging/produksi.
- Catat `migrate:status` dan skema aktual.
- Siapkan salinan DB untuk uji migration.

### Fase 1 — Database dan Model

- Buat migration bertarget (tanpa menjalankan global).
- Jalankan `--pretend`, lalu `--path` di staging.
- Update `User` dan `Generus` (relasi, fillable, cast).
- Verifikasi FK/index/enum.

### Fase 2 — Autentikasi dan Otorisasi

- `LoginController` identifier email/username + `is_active`.
- Redirect role, root `/`, proteksi `/dashboard` dan profil admin.
- Guard Livewire portal.
- Layout portal.
- Uji login Admin dan Generus.

### Fase 3 — Manajemen Akun Generus

- `UsernameGenerator` + sequence.
- `KredensialGenerator`.
- Halaman admin `AkunGenerus\Index`.
- Generate massal/filter, reset, aktivasi, ekspor Excel.
- Uji relasi 1:1 dan larangan akun ganda.

### Fase 4 — Service Presensi

- Buat `PresensiGenerusService` (belum mengubah kartu/manual).
- Pindahkan logika validasi peserta/tanggal ke service/helper.
- Tambah test regresi kartu/manual terlebih dahulu.
- QR memakai service; kartu/manual tetap kode lama.

### Fase 5 — QR dan Portal

- `QrPresensiTokenService`.
- Tampilan QR di detail kegiatan.
- Komponen `GenerusPortal\Scan` + JS scanner.
- Dashboard/profil/riwayat.
- Uji alur end-to-end di HTTPS.

### Fase 6 — Pengujian Menyeluruh dan Hardening

- Jalankan seluruh skenario pengujian (bagian 9).
- Perbaiki temuan.
- Uji beban ringan generate akun bersamaan.
- Uji regresi laporan.

### Fase 7 — Opsional: Refactor Kartu/Manual ke Service

- Setelah QR stabil dan regresi lulus.
- Ganti pemanggilan kartu/manual ke `PresensiGenerusService` tanpa mengubah perilaku.
- Jalankan ulang test regresi.

**Jawaban evaluasi:** `PresensiGenerusService` dibuat **sebelum** mengubah kartu/manual. QR langsung memakai service; kartu/manual baru direfactor pada fase terpisah setelah pengujian regresi.

### 8.1 Gate penerimaan per fase

| Fase | Gate (harus lulus sebelum lanjut) |
|---|---|
| 0 | Backup & salinan DB tersedia; `migrate:status` dan skema aktual tercatat |
| 1 | Migration `--pretend` bersih; `--path` sukses di staging; relasi/fillable/cast terverifikasi |
| 2 | Login Admin & Generus lulus; `/dashboard` & profil admin tertutup untuk Generus; `/home` tidak 404 |
| 3 | Generate massal idempoten; username unik; tanpa akun ganda; ekspor kredensial benar |
| 4 | `PresensiGenerusService` lulus unit test; kartu/manual belum berubah perilakunya |
| 5 | QR end-to-end sukses di HTTPS; token palsu/kedaluwarsa ditolak |
| 6 | Seluruh skenario bagian 9 lulus; regresi laporan hijau |
| 7 | Refactor kartu/manual opsional lulus ulang regresi |

---

## 9. Skenario Pengujian

### 9.1 Autentikasi dan otorisasi

- Login Admin dengan email + password berhasil → dashboard admin.
- Login Generus dengan username + password berhasil → portal.
- Login Generus dengan email (jika ada) tetap sesuai aturan (username-only untuk generus).
- Login username salah / password salah → gagal.
- Akun `is_active=0` → login ditolak.
- Generus mengakses `/dashboard` → 403/redirect.
- Admin mengakses `/generus/*` → 403/redirect.
- Generus mengakses komponen Livewire admin → 403.
- Logout menghapus sesi dan `current_session`.

### 9.2 Manajemen akun

- Generate massal hanya untuk Generus tanpa akun.
- Generate berdasarkan filter desa/kelompok.
- Tidak ada akun ganda untuk satu `ms_generus_id`.
- Username unik dan berurutan (`GNR0001`, `GNR0002`).
- Generate bersamaan (dua proses) tidak menghasilkan username duplikat.
- Reset password menghasilkan hash baru dan plaintext baru.
- Aktivasi/nonaktivasi berpengaruh pada login.
- Ekspor Excel berisi username + password awal; tidak tersimpan plaintext di DB.
- Relasi `ms_pengguna.ms_generus_id` benar; data Generus tidak terduplikasi.

### 9.3 QR dan presensi

- QR valid + kegiatan aktif + tanggal sesuai + peserta → tercatat `hadir`, `verifikasi='qr'`.
- Token QR dimodifikasi → ditolak.
- Token QR kedaluwarsa → ditolak.
- Kegiatan `status='selesai'`/`draft` → ditolak.
- Di luar tanggal kegiatan (sekali/rutin/khusus) → ditolak.
- Generus bukan peserta (scope/jenjang/status tidak sambung) → ditolak.
- Presensi ganda pada tanggal sama → ditolak, tidak menambah baris.
- Dua request bersamaan → hanya satu baris (unique index).
- Scan kedua setelah sukses → pesan duplikat.
- Kamera belakang dipakai; kamera berhenti setelah scan.
- Izin kamera ditolak → pesan jelas.
- Scan tanpa login → diarahkan login.
- Identitas tidak bisa dipalsukan lewat parameter request.

### 9.4 Riwayat

- Generus hanya melihat presensi miliknya.
- Tidak bisa mengakses riwayat Generus lain (ubah parameter/ID).
- Pagination dan filter bekerja.

### 9.5 Regresi presensi existing

- Presensi kartu: scan `nomor_kartu` valid → `verifikasi='kartu'`.
- Presensi kartu: kartu tidak valid/tidak peserta/tanggal salah → pesan tetap.
- Presensi manual: hadir, izin, batal presensi tetap berjalan.
- Presensi manual: presensi ganda tetap ditolak.
- Laporan rutin: matrix tanggal dan total tetap.
- Laporan khusus: matrix jadwal dan total tetap.
- Laporan event: target/realisasi/alfa/persentase tetap.
- Ekspor PDF laporan tetap.
- Data lama `manual`/`kartu` tetap terbaca.

### 9.6 Non-fungsional

- HTTPS + kamera pada Android/iOS.
- Performa daftar akun dengan filter.
- Tidak ada plaintext password di DB/log/response setelah proses selesai.
- Rate limit login (opsional) tidak mengganggu Admin.

---

## 10. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Migration repo tidak sinkron | `migrate` global gagal/merusak | Migration bertarget `--path`, guarded, backup, staging |
| `email` NOT NULL | Akun Generus tanpa email gagal dibuat | `email` nullable + unique tetap |
| Tidak ada kolom aktivasi | Tidak bisa nonaktivasi | Tambah `is_active` |
| `User` tanpa `SoftDeletes` | Tidak bisa pakai `deleted_at` untuk nonaktivasi | Gunakan `is_active`, bukan soft delete |
| Race condition username | Duplikat username | Sequence atomik + unique index + retry |
| `COUNT(*)` tidak akurat | Nomor bentrok | Gunakan sequence, bukan COUNT |
| Token QR dipalsukan | Presensi ilegal | `Crypt`/signed token + validasi `kid`/`exp` |
| QR difoto/dibagikan | Presensi dari luar lokasi | `exp` pendek + status/tanggal; GPS tidak wajib v1 |
| Kegiatan tidak pernah `selesai` | Presensi bisa terus terbuka | Gunakan `status` + tambah aksi tutup (di luar scope QR) atau jendela waktu |
| Validasi hanya tanggal | Presensi di luar jam | Ikuti existing v1; pertimbangkan jendela jam di iterasi berikut |
| Presensi ganda/race | Baris ganda | Unique index + transaksi + tangani duplicate |
| Generus akses admin | Kebocoran data | Middleware role + guard Livewire + proteksi route |
| `/dashboard` auth-only | Generus masuk admin | Tambah `peran:SUPERADMIN,ADMIN` |
| `RedirectIfAuthenticated` `/home` | 404 | Perbaiki redirect sadar-role |
| `nama` NOT NULL | Duplikasi nama Generus | Isi `nama` = username; tampilkan nama dari relasi |
| Password awal terekspos | Risiko keamanan | Tampilkan sekali/ekspor; hash di DB; reset menghasilkan baru |
| Ekspor kredensial bocor | Akun disalahgunakan | Batasi akses admin, file sementara, hapus setelah diunduh |
| Enum alteration mengunci tabel | Downtime singkat | Jalankan di maintenance window |
| FK gagal | Migration berhenti | Kolom baru, data valid; uji staging |
| Collation username case-insensitive | Tabrakan beda huruf | Generator uppercase; login normalisasi uppercase |
| `current_session` single-session | Satu akun multi-perangkat logout | Dokumentasikan; pertimbangkan pengecualian untuk GENERUS |
| Route presensi publik existing | Token bisa disalahgunakan | Di luar scope; pertahankan throttle, catat sebagai risiko lanjutan |
| `jadwal_khusus varchar(200)` | JSON terpotong | Catat sebagai bug existing; tidak diubah di fase QR |
| Enum `sakit` tidak ada | Kode referensi `sakit` | Tidak dipakai QR; catat untuk perbaikan terpisah |

### 10.1 Keputusan yang bertentangan/berimplikasi pada kondisi aktual

1. **Login Generus username-only vs `email NOT NULL`.** Perlu `email` nullable (atau email sintetis). Rekomendasi: nullable.
2. **Aktivasi/nonaktivasi vs tidak ada kolom status.** Perlu `is_active`; `SoftDeletes` tidak dipakai `User`.
3. **`nama` NOT NULL vs larangan duplikasi data.** Isi `nama` dengan username; nama Generus diambil dari relasi.
4. **Kegiatan harus aktif vs `status` tidak pernah di-set `selesai` oleh kode.** QR tetap aman karena hanya menerima `aktif`; penutupan kegiatan perlu aksi terpisah/manual.
5. **Validasi tanggal existing hanya level tanggal, bukan jam.** QR mengikuti perilaku existing pada v1.
6. **`/dashboard` dan profil admin saat ini `auth`-only.** Harus dipersempit agar Generus tidak masuk.
7. **Guard Livewire berbasis namespace.** Namespace portal baru wajib didaftarkan.
8. **Form pengguna admin tidak boleh membuat `GENERUS` tanpa relasi.** Biarkan `Rule::in` existing; akun Generus hanya lewat modul kelola akun.

---

## 11. Ringkasan Keputusan Teknis Final

- Guard tetap `web`; model tetap `App\Models\User`; tabel tetap `ms_pengguna`.
- Role baru `GENERUS`; relasi 1:1 via `ms_pengguna.ms_generus_id` (nullable, unique, FK).
- `ms_pengguna.username` unik untuk Generus; Admin tetap email.
- `email` dibuat nullable; `is_active` ditambahkan untuk aktivasi.
- Generator username memakai `ms_sequence` atomik + unique index + retry, bukan `COUNT(*)`.
- Password awal acak + `Hash::make`, ditampilkan/ekspor sekali, tidak pernah plaintext di DB.
- Presensi QR menulis ke `presensi_kegiatan_generus` dengan `verifikasi='qr'`, hanya `hadir`.
- QR memakai signed/encrypted token berisi `ms_kegiatan_generus_id` + `exp`.
- Identitas Generus dari `auth()->user()->ms_generus_id`.
- Validasi status aktif, tanggal, dan kepesertaan memakai mekanisme existing.
- `PresensiGenerusService` dibuat sebelum refactor kartu/manual; QR memakainya lebih dulu.
- Migration dilakukan bertarget `--path`, tidak global, dengan guard idempotent.
- Kartu, manual, laporan, dan login/dashboard Admin tetap berjalan.

---

## 12. Matriks Ketertelusuran Keputusan Final

Tabel ini memastikan setiap keputusan final dan tugas finalisasi tercermin di dokumen.

### 12.1 Keputusan desain → lokasi dokumen

| Keputusan final | Bagian |
|---|---|
| Guard `web` existing, model `User`, tabel `ms_pengguna` | 1.1, 4.1, 7.3 |
| Role `GENERUS` | 2.2.A, 4.1, 4.6 |
| Relasi 1:1 via `ms_pengguna.ms_generus_id` | 2.2.C, 4.1 |
| `username` unik | 2.2.B, 4.2, 6.1 |
| Admin login email; Generus login username | 4.2, 4.6 |
| Tanpa guard/provider/tabel akun baru | 1.3, 7.3 |
| Username `GNR0001` dst, race-safe, bukan `COUNT(*)` | 6.1, 9.2, 10 |
| Password acak + hash, tampil sekali/ekspor, reset baru | 6.2, 9.2 |
| Generate akun massal + filter desa/kelompok + status | 5.2, 9.2 |
| Akun terhubung `ms_generus`, tanpa duplikasi data | 2.2.C, 5.2 |
| Satu QR per kegiatan, token signed/encrypted | 6.4, 6.5 |
| Scan kamera belakang, wajib login, identitas dari auth | 6.6, 6.7, 4.1 |
| Presensi ke `presensi_kegiatan_generus`, `verifikasi='qr'`, hanya `hadir` | 2.2.F, 6.3 |
| Validasi peserta & tanggal existing | 6.3, 9.3 |
| Tanpa GPS v1 | 1.3, 10 |
| Kartu & manual tetap; laporan tidak rusak; admin tidak terganggu | 8, 9.5, 10 |

### 12.2 Tugas finalisasi → lokasi dokumen

| Tugas | Bagian |
|---|---|
| 1. Perbarui dokumen sesuai keputusan final | Seluruh dokumen + 12 |
| 2. Strategi migration aman (repo tidak sinkron) | 3 |
| 3. Urutan implementasi per fase | 8, 8.1 |
| 4. Daftar file dibuat/diubah | 7 |
| 5. Login username/email tanpa merusak LoginController | 4.2 |
| 6. Generator username race-safe | 6.1 |
| 7. Proteksi akses Generus & Admin | 4.3, 4.4, 4.6, 5.1 |
| 8. Uji regresi kartu/manual/laporan | 9.5 |
| 9. Seluruh keputusan tercermin | 1–12 |
