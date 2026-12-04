# Audit Teknis Aplikasi TemanGenerus

| Atribut | Nilai |
|---|---|
| Proyek | TemanGenerus (`C:\laragon\www\ppg-sragen-kota`) |
| Tanggal audit | 5 Desember 2026 |
| Metode | Audit statis read-only (kode, route, migration, skema DB aktual) |
| Perubahan kode | Tidak ada (working tree bersih) |
| Stack | PHP 8.3.30, Laravel 10.48.25, Livewire 2.12.8, Maatwebsite Excel 3.1.67, MySQL, Bootstrap/Velzon |
| Inventaris | 32 Controller, 116 komponen Livewire, 21 Model, 169 Blade view, 46 FormRequest, 23 Policy, 26 file migration |

---

## A. Executive Summary

Aplikasi TemanGenerus adalah aplikasi monolit Laravel + Livewire untuk pengelolaan data generus (desa, kelompok, kegiatan, presensi, kurikulum, pengurus, infaq, dan sistem pengguna). Secara fitur, cakupan sudah luas dan banyak alur utama telah berjalan, namun kualitas rekayasa belum konsisten.

**Kesiapan produksi: BELUM SIAP (kondisi saat ini).** Tiga risiko utama:

1. **Celah otorisasi (P0).** Route `/sistem/*` dan `/temanpengurus/*` hanya dilindungi middleware `auth`. Setiap pengguna yang login (termasuk peran `USER`) dapat mengakses manajemen pengguna dan modul pengurus melalui URL langsung, bahkan dapat membuat akun `SUPERADMIN`. Pembatasan saat ini hanya disembunyikan di sidebar (`@can`), bukan ditegakkan di server.
2. **Migrasi tidak dapat diandalkan (P0).** `php artisan migrate:status` menunjukkan hanya 12 migrasi berstatus `Ran`; 14 migrasi lain `Pending`, padahal tabelnya sudah ada di DB. Skema DB aktual dibangun manual dan berbeda dari file migration. `migrate:fresh` akan menghasilkan skema yang salah dan beberapa migrasi pasti gagal (indeks pada kolom yang tidak ada, tabel duplikat, nama tabel berbeda).
3. **Beberapa alur simpan aktif pasti gagal (P1).** Pembuatan Kegiatan Pengurus, simpan Template Pesan, simpan Penilaian Kurikulum, dan pembuatan Pengurus tanpa kelompok akan menghasilkan error SQL karena ketidaksesuaian validasi/model dengan skema.

Temuan positif: penggunaan transaksi DB, soft delete, token acak untuk presensi, validasi input yang cukup luas, eager loading pada banyak query, serta proteksi hapus data yang masih berelasi.

Skor indikatif (0–10): Keamanan 4, Keandalan data 4, Kualitas kode 5, UI/UX 6, Dokumentasi 2, Test 1.

---

## B. Ruang Lingkup & Metodologi

Cakupan:
- Struktur proyek, dependency, konfigurasi, dan route.
- Seluruh Controller, komponen Livewire, Model, FormRequest, Policy, Middleware, Provider.
- Seluruh file migration dan perbandingannya dengan skema DB aktual `ppgsragenkota` (dump read-only via script sementara di luar workspace).
- Blade view aktif dan relasi antar-komponen.
- Pola validasi, otorisasi, transaksi, query mentah, upload, dan UI.

Metode:
- Pembacaan kode statis dan penelusuran referensi (`@livewire`, `livewire:`, `use App\Models\...`).
- `php artisan route:list` dan `php artisan migrate:status`.
- Introspeksi `information_schema` untuk kolom, tipe, default, dan indeks.
- Verifikasi silang: komponen yang direferensikan view vs file kelas; migration vs DB; validasi vs kolom NOT NULL/enum.
- Tidak menjalankan mutasi data, tidak mengubah `.env`, tidak menjalankan `migrate`, `seed`, atau `composer update`.

Batasan:
- Tidak ada pengujian runtime browser/end-to-end; temuan runtime disimpulkan dari kode + skema.
- Beberapa line number bersifat indikatif; lokasi file adalah acuan utama.

---

## C. Gambaran Arsitektur

- **Pola:** Monolit server-rendered; Controller hanya mengembalikan view, sedangkan hampir seluruh logika CRUD berada di komponen Livewire.
- **Routing:** `routes/web.php` (satu-satunya file route fungsional). Route dikelompokkan: publik (login, presensi token), `auth`, dan `peran:SUPERADMIN,ADMIN`.
- **Frontend:** Blade + Livewire 2 + Bootstrap (template Velzon). Interaksi modal via event browser (`alertify-*`, `hide-modal`, `show-modal`).
- **Database:** MySQL, nama tabel berprefiks `ms_`/`tr_`/`trx_`, primary key kustom (mis. `ms_pengguna_id`), soft delete pada banyak tabel.
- **Otorisasi:** Gate didefinisikan di `AuthServiceProvider` dan dipakai di sidebar; Policy (23 file) kosong dan tidak terdaftar.
- **Validasi:** Sebagian besar memakai `$rules` di komponen; 46 FormRequest ada tetapi tidak dipakai.

---

## D. Audit Database & Migrasi

### D.1 Status migrasi
`php artisan migrate:status`:
- `Ran` (12): users, password_reset_tokens, failed_jobs, personal_access_tokens, desas, generuses, kelompoks, absensis, kegiatans, absensi_kegiatans, akses_penggunas, daerahs.
- `Pending` (14): t_r_infaqs, penguruses, dapukans, penempatan_dapukans, kegiatan_penguruses, presensi_kegiatans, t_r_infaq_penguruses (2 file), periode_kurikulums, jenjang_kurikulums, aspek_kurikulums, materi_kurikulums, penilaian_materi_kurikulums, template_pesans.

Padahal DB aktual memiliki hampir semua tabel tersebut. Artinya **DB dibangun manual/import, bukan lewat migration**. Ini membuat environment baru tidak dapat direproduksi.

### D.2 Ketidaksesuaian migration vs DB aktual (contoh terverifikasi)

| Migration | Isi migration | DB aktual | Dampak |
|---|---|---|---|
| `2014_10_12_000000_create_users_table.php` | tabel `ms_pengguna` tanpa `telepon`, `current_session`; `peran` string | ada `telepon`, `current_session`; `peran` enum `SUPERADMIN/ADMIN/USER` | `migrate:fresh` menghilangkan kolom yang dipakai `LoginController` |
| `2025_02_23_204305_create_desas_table.php` | tanpa kolom `peta` | ada `peta` | form Desa menyimpan `peta` → gagal pada skema migration |
| `2026_05_17_113211_create_t_r_infaqs_table.php` | kolom `ms_kegiatan_id` | kolom `ms_kegiatan_generus_id` | relasi model rusak pada DB hasil migration |
| `2026_05_19_180107_create_kegiatan_penguruses_table.php` | punya `scope`, `ms_kelompok_id`, `ms_desa_id`, `target`; indeks `target_pengurus` | tanpa kolom tersebut; ada `token` NOT NULL | migration **pasti gagal** karena indeks `target_pengurus` tidak ada |
| `2026_05_22_221111_create_presensi_kegiatans_table.php` | tabel `presensi_pengurus`; tanpa `tanggal_presensi`, `tempat`, `alamat`, `peta`, `verifikasi`; unique `(presensi_pengurus_id, ms_pengurus_id)` | tabel `presensi_kegiatan_pengurus` dengan kolom lengkap | nama tabel & skema berbeda; unique salah |
| `2026_05_24_214809` & `2026_05_24_214925` | dua-duanya membuat `t_r_infaq_penguruses` kosong | tabel aktual `tr_infaq_pengurus` | duplikasi; migration kedua gagal “table already exists” |
| `2026_05_29_103531_create_penilaian_materi_kurikulums_table.php` | tanpa `ms_materi_kurikulum_id`, tanpa `status` | ada `ms_materi_kurikulum_id`; tanpa `status` | penilaian tidak dapat menyimpan per materi |
| `2026_06_08_134215_create_template_pesans_table.php` | punya `scope`, tanpa `status`; `down()` menghapus `template_pesan` | tanpa `scope`, tanpa `status` | kode menyimpan `status` → gagal |

### D.3 Indeks & integritas
- `presensi_kegiatan_pengurus` memiliki unique **salah**: `(presensi_kegiatan_pengurus_id, ms_pengurus_id)` — seharusnya `(ms_kegiatan_pengurus_id, ms_pengurus_id, tanggal_presensi)`. Akibatnya duplikasi presensi tidak dicegah oleh DB.
- `trx_penilaian_materi` **tidak memiliki unique** pada `(ms_kelompok_id, ms_periode_kurikulum_id, ms_jenjang_kurikulum_id, ms_materi_kurikulum_id)`, padahal kode memakai `updateOrCreate` → rawan duplikasi.
- `tr_infaq` / `tr_infaq_pengurus` tidak memiliki indeks pada FK kegiatan → query laporan berpotensi lambat.
- Tabel backup `ms_akses_pengguna_copy1` dan `ms_pengguna_copy1` masih ada di DB (sisa migrasi data manual) → risiko kebingungan dan penyimpanan.

### D.4 Rekomendasi
1. Jadikan migration sebagai satu-satunya sumber kebenaran. Buat baseline migration baru yang merepresentasikan skema aktual, lalu arsipkan migration lama.
2. Perbaiki nama tabel/kolom/indeks yang salah dan hapus duplikasi migration.
3. Tambahkan unique constraint presensi pengurus dan penilaian materi.
4. Tambahkan indeks FK yang belum ada; hapus tabel backup.
5. Sediakan seeder minimal (superadmin, daerah, contoh desa/kelompok) agar instalasi baru berjalan.

---

## E. Audit Backend / Controller

- Sebagian besar Controller (17 dari 32 berukuran ≤30 baris) hanya mengembalikan view; logika ada di Livewire. Ini konsisten, tetapi menyisakan banyak Controller “stub” resource yang tidak terpakai: `AksesPenggunaController`, `DaerahController`, `DapukanController`, `TRInfaqController`, `TRInfaqPengurusController`, `PengurusController`, `PenempatanDapukanController`, `MateriKurikulumController`, `PeriodeKurikulumController`, `JenjangKurikulumController`, `PenilaianMateriKurikulumController`, `AspekKurikulumController`, `TemplatePesanController`, dan `Periode.php`, `PeriodeDanJenjang.php`.
- **Import model tidak valid** (tidak fatal selama tidak dipakai):
  - `DashboardController` mengimpor `ModelLogPeraga`, `ModelPeraga`, `ModelPerangkatPembaca`, `ModelRFID`, `ModelVideo` yang tidak ada.
  - `LoginController` mengimpor `ModelPengguna` yang tidak ada.
- **Dead route:** `LoginController::authenticate` mengarahkan peran `kantin` ke `route('smartCanteen.dashboard')` yang tidak terdaftar. Saat ini tidak terpicu karena enum `peran` hanya `SUPERADMIN/ADMIN/USER`, tetapi tetap kode mati berbahaya bila enum diperluas.
- `HelperController` menyediakan format tanggal Indonesia dan normalisasi telepon; normalisasi telepon dipakai import, tetapi `ImportGenerus` juga punya method privat `normalizePhone()` yang tidak dipakai.
- Route publik presensi token (`/operasional/presensi-kegiatan-kartu/{token}`, `/operasional/presensi-kegiatan/{token}`) tidak memakai auth/rate limit — memang by design token, tetapi perlu throttling dan validasi token yang lebih ketat.

---

## F. Audit Komponen Livewire

### F.1 Komponen yang direferensikan tetapi kelasnya tidak ada (13 referensi; di antaranya)
Semua berada di view orphan atau view komponen orphan, sehingga belum memicu 500 pada halaman aktif:
- `laporan.daerah.kegiatan-event.index/report`
- `laporan.kegiatan-rutin.index`
- `laporan.kelompok.kegiatan-event.index/report`
- `laporan.kelompok.kegiatan-rutin.index/report`
- `operasional.kegiatan-event.attendance` (di `resources/views/livewire/operasional/laporan-kegiatan/*`)
- `operasional.kegiatan-rutin.attendance` (idem)
- `widget.kartu-jurnal-detail` dan `widget.kartu-transaksi-jurnal` (di `TEMANPENGURUS/DASHBOARD/v_index.blade.php`, tetapi **dikomentari**)

Catatan: `LAPORAN/*` tidak dapat diakses karena route-nya dikomentari di `routes/web.php`. View `resources/views/livewire/operasional/laporan-kegiatan/*` juga tidak direferensikan view mana pun (orphan).

### F.2 Komponen tanpa referensi (8)
`Dashboard\CTAGenerus`, `Dashboard\CTALaporanKegiatan`, `Dashboard\CTALaporanKehadiran`, `MateriKurikulum\Create`, `MateriKurikulum\Delete`, `MateriKurikulum\Edit`, `TemanPengurus\Dashboard\CTAPengurus`, `TemanPengurus\Dashboard\Index`.
- `TemanPengurus\Dashboard\Index` tidak dipakai karena route memakai Controller, bukan komponen.
- `MateriKurikulum\Create/Edit/Delete` sudah digantikan logika inline di `MateriKurikulum\Index`.
- Deteksi ini dapat memuat false positive untuk nama berakronim (mis. CTA) karena konversi kebab-case; verifikasi manual disarankan sebelum menghapus.

### F.3 Komponen bermasalah (runtime)
- **`Administrasi\KegiatanGenerus\Report`** memakai `App\Models\Kegiatan` dan `App\Models\PresensiKegiatan` yang tidak ada, serta kolom `ms_kegiatan_id` (tabel aktual memakai `ms_kegiatan_generus_id`). Jika diaktifkan → fatal error. Saat ini hanya dirujuk view orphan.
- **`Administrasi\KegiatanGenerus\Detail`** mengimpor `App\Models\Kegiatan` (tidak dipakai), tidak fatal.
- **`Operasional\PresensiKegiatan\Index`** dan **`Infaq\Create`** mengimpor `App\Models\Kegiatan` (tidak dipakai).
- **`Parameter\PeriodeJenjangKelompokKurikulum`** memanggil `Desa::query()` tanpa `use App\Models\Desa`. Di namespace `App\Http\Livewire\Parameter`, `Desa` menunjuk ke komponen Livewire `Parameter\Desa`, bukan model → fatal saat user dengan akses `daerah` membuka Laporan KBM.
- **`Parameter\PeriodeDesa`** memakai `->orWhere('ms_daerah_id', ...)` padahal `ms_desa` tidak punya kolom itu → fatal untuk user non-superadmin dengan scope `daerah`.
- **`LaporanKegiatan\Index`** menduplikasi hampir seluruh logika `Administrasi\KegiatanGenerus\Index`; keduanya memakai `JSON_TABLE` (butuh MySQL 8+).
- **`KegiatanEvent\Report` / `KegiatanRutin\Report` / `KegiatanKhusus\Report`** mengakses `$this->kegiatan->ms_desa->nama_desa` tanpa null-safe; dapat fatal jika `ms_desa_id` null.
- **`Sistem\Pengguna\Create/Edit`** memakai `dd($e->getMessage())` di blok `catch` → menghentikan request dan membocorkan pesan SQL.
- **`Sistem\TemplatePesan\Create`** memakai `$this->fill([... 'template_pesan_generus_id' ...])`; karena `template_pesan_generus_id` tidak ada di `$fillable`, ID tidak terisi sehingga mode edit memanggil `findOrFail(null)`.

### F.4 Pola baik
- `firstOrCreate` pada presensi generus/pengurus memberi idempotensi.
- Pengecekan relasi sebelum hapus (desa dipakai kelompok, kelompok punya generus, kegiatan punya presensi, pengurus punya penempatan).
- Penggunaan `DB::transaction`/`beginTransaction` pada operasi multi-tabel.
- `withCount`, `withSum`, dan eager loading cukup sering dipakai.

---

## G. Audit Model & Relasi

- `User`: tabel `ms_pengguna`, PK `ms_pengguna_id`, cast `password => hashed`; helper peran ada. `isAdminDaerah()` bergantung pada `aksesDaerah()`.
- `Daerah`: relasi `ms_desa()` memakai `ms_desa.ms_daerah_id` yang **tidak ada** di DB → relasi rusak.
- `Desa`: `ms_pengguna()` belongsToMany memakai pivot `ms_akses_pengguna` dengan kunci `ms_desa_id` yang **tidak ada** (pivot aktual memakai `scope_id`/`scope_type`) → relasi rusak.
- `KegiatanGenerus`: cast `hari_rutin`/`jadwal_khusus` = `array`, tetapi kolom DB `varchar(200)`. Eloquent menyimpan JSON; untuk `jadwal_khusus` yang berisi beberapa jadwal, panjang JSON mudah melewati 200 karakter → truncation/`Data too long`. `totalAlfa()` memakai status `sakit` yang tidak ada pada enum (`hadir/izin/alpha`).
- `TemplatePesanGenerus`: `$fillable` memuat `status`, accessor `nama_target` memakai `$this->scope`; keduanya tidak ada di DB → error saat dipakai.
- `TRInfaq`/`TRInfaqPengurus`: konsisten dengan DB.
- `PenilaianMateriKurikulum`: `$fillable` benar, tetapi tidak ada kolom `status`; kode menulis `status` → gagal.
- `TemanPengurus\KegiatanPengurus`: relasi `presensi_kegiatan_pengurus()` memakai kelas `PresensiKegiatanPengurus` tanpa `use` yang benar (di namespace `App\Models\TemanPengurus` kelas itu ada, jadi resolusi benar). Namun import `App\Models\PresensiKegiatan` (tidak ada) tidak terpakai.
- `TemanPengurus\Pengurus`: kolom `ms_kelompok_id` wajib; tidak ada `ms_desa_id`.
- `AksesPengguna`: relasi `ms_daerah/ms_desa/ms_kelompok` memakai `scope_id` (benar), tetapi `$fillable` memuat `ms_desa_id` yang tidak ada.

---

## H. Audit Otorisasi & Keamanan

- **P0:** `routes/web.php` menempatkan `/sistem/*` dan seluruh `/temanpengurus/*` hanya di grup `auth`. `@can` di sidebar tidak mengeksekusi otorisasi server-side. Dampak: pengguna `USER` dapat:
  - membuka `/sistem/akses-pengguna` dan membuat/mengubah pengguna, termasuk `peran = SUPERADMIN` (`Sistem\Pengguna\Create` tidak membatasi pilihan peran);
  - membuka `/sistem/template-pesan`;
  - mengakses modul TemanPengurus (data pengurus, kegiatan, presensi, infaq).
- Gate `view-sistem`, `is-superadmin`, dsb. sudah ada tetapi tidak dipakai di route/middleware maupun method komponen.
- 23 Policy kosong dan `$policies = []` → tidak ada otorisasi per-model.
- 46 FormRequest memiliki `authorize(): false` dan `rules(): []`; tidak dipakai.
- Scoping data tidak konsisten: `Parameter\Desa` membatasi desa sesuai akses, tetapi `Administrasi\Desa\Index` dan `Administrasi\Kelompok\Index` menampilkan seluruh desa/kelompok tanpa filter akses. `Administrasi\KegiatanGenerus\Index` juga menampilkan kegiatan `scope = daerah` ke semua user yang bisa membuka halaman.
- Presensi publik via token: tidak ada throttle; token 8 karakter (ruang ~2^40) relatif aman tetapi sebaiknya diberi rate limit dan masa berlaku.
- Route `/monitoring/kegiatan-generus` berada di luar grup `auth` dan menampilkan nama generus, kelompok, serta rekap kehadiran untuk desa yang dipilih siapa pun. Konfirmasi apakah ini memang monitoring publik; jika tidak, tambahkan autentikasi/token dan batasi data yang ditampilkan.
- `dd()` pada `Sistem\Pengguna` membocorkan detail SQL ke pengguna.
- Tidak ada `.env.example`; konfigurasi `APP_DEBUG` bergantung `.env` yang tidak boleh disimpan di repo.

---

## I. Audit Validasi & Integritas Data

Temuan yang membuat simpan gagal / data tidak valid:
1. **KegiatanPengurus Create**: `tanggal` tidak ada di `$rules` dan `$this->tanggal = ''`, sedangkan DB `tanggal` NOT NULL → insert gagal. (P1)
2. **Pengurus Create**: `ms_kelompok_id` tidak divalidasi/required, DB NOT NULL; `ms_desa_id` divalidasi tetapi tidak disimpan. (P1)
3. **Template Pesan**: `status => 1` dikirim ke tabel tanpa kolom `status`; `fill()` tidak mengisi PK non-fillable. (P1)
4. **Penilaian Kurikulum**: `status => 'draft'` dikirim ke `trx_penilaian_materi` tanpa kolom `status`. (P1)
5. **Jenjang kegiatan**: rule memakai `pra_remaja`, enum DB memakai `pra_nikah`; pilihan `pra_nikah` dari UI akan ditolak validasi. (P1)
6. **hari_rutin/jadwal_khusus**: array disimpan ke `varchar(200)`; JSON jadwal khusus berpotensi melebihi batas. (P1)
7. **Status kehadiran**: enum DB `hadir/izin/alpha`, tetapi kode memakai `sakit` (hitungan alfa selalu salah) dan menampilkan fallback `alfa`. (P2)
8. **Import**: `ImportKartu` dan `Import` hanya memvalidasi `mimes` tanpa batas ukuran/jumlah baris. (P2)
9. **MateriKurikulum\Index**: `mount()` otomatis menambah satu baris form kosong, dan `save()` memvalidasi seluruh `forms` dengan `required`; bila pengguna menambah baris lalu tidak mengisinya, seluruh simpan gagal. (P2)
10. **KegiatanGenerus\Create** hardcode `ms_daerah_id = '1'`; `Sistem\Pengguna\Create` memakai `auth()->user()->ms_daerah_id ?? 1` padahal User tidak punya atribut itu → selalu 1. (P2)

---

## J. Audit UI/UX & Frontend

- 169 Blade view; 63 modal, 39 `table-responsive`, 178 `@error`, 155 atribut `aria-*` (sebagian dari template).
- 150 penggunaan `style="..."` inline → sulit dipelihara dan tidak konsisten dengan design token.
- Hanya 10 penggunaan `wire:loading` untuk 116 komponen → umpan balik saat proses lama minim (export/import/presensi).
- 71 `wire:ignore.self` menandakan banyak modal Bootstrap dikelola manual; rawan state tidak sinkron.
- Beberapa tabel memuat seluruh data tanpa pagination (`Administrasi\Desa\Index`, `Administrasi\Kelompok\Index`, `TemanPengurus\Dapukan\Index`), berisiko lambat saat data besar.
- Navigasi sidebar menggunakan `@can`, tetapi route tidak; menu “Akses Pengguna” hanya disembunyikan, bukan dilindungi.
- Beberapa halaman laporan lama (folder `LAPORAN`, `livewire/operasional/laporan-kegiatan`) masih ada dan membingungkan karena route-nya mati.
- Bahasa: locale aplikasi `en`, sementara antarmuka berbahasa Indonesia; format tanggal memakai helper manual.
- Beberapa view menampilkan status dengan fallback `alfa` sementara data tersimpan `alpha`/tidak ada.

---

## K. Kualitas Kode & Maintainability

- Duplikasi logika besar: `Administrasi\KegiatanGenerus\Index` vs `LaporanKegiatan\Index`; `TemanPengurus\KegiatanPengurus\Index` vs `TemanPengurus\Operasional\KegiatanPengurus\Index`.
- Banyak import tidak terpakai dan model yang tidak ada (lihat E/F).
- Controller resource 58 baris yang tidak terpakai; 46 FormRequest dan 23 Policy kosong/tidak terpakai.
- Tidak ada test fungsional; hanya `ExampleTest` bawaan. `phpunit.xml` masih mengomentari konfigurasi DB.
- README masih README Laravel default; tidak ada `.env.example`; tidak ada dokumentasi domain/ERD.
- Beberapa method/atribut publik komponen tidak dipakai (mis. `setActiveTab`, `namaJenjang`, `status` filter yang tidak diterapkan).
- Penggunaan `match`/arrow function modern sudah baik, tetapi penamaan tidak konsisten (campur Indonesia/Inggris, `TrInfaq` vs `TRInfaq`).
- Tidak ada formatter/linter pipeline yang terlihat di CI; `laravel/pint` tersedia di dev.

---

## L. Register Temuan & Prioritas

### L.1 Ringkasan

| ID | Prioritas | Kategori | Lokasi | Ringkasan |
|---|---|---|---|---|
| P0-01 | P0 | Keamanan | `routes/web.php`, `Sistem\Pengguna\*`, sidebar | Eskalasi hak akses: route sistem/temanpengurus hanya `auth`; user biasa bisa kelola pengguna & buat SUPERADMIN |
| P0-02 | P0 | Database | `database/migrations/*` | Migrasi tidak sinkron dengan DB; `migrate:fresh` gagal/salah skema |
| P1-01 | P1 | Fungsional | `TemanPengurus\KegiatanPengurus\Create.php` | `tanggal` NOT NULL tidak divalidasi → simpan selalu gagal |
| P1-02 | P1 | Fungsional | `Sistem\TemplatePesan\Create.php`, model | Kolom `status` tidak ada; `fill()` tidak mengisi PK → gagal simpan/edit |
| P1-03 | P1 | Fungsional | `PenilaianKurikulum\Evaluation.php` | Menulis `status` ke tabel tanpa kolom `status` → gagal simpan |
| P1-04 | P1 | Fungsional | `TemanPengurus\Pengurus\Create.php` | `ms_kelompok_id` tidak required padahal NOT NULL; `ms_desa_id` tidak disimpan |
| P1-05 | P1 | Validasi | `Administrasi\KegiatanGenerus\Create/Edit.php` | Rule `pra_remaja` vs enum DB `pra_nikah` |
| P1-06 | P1 | Data | `KegiatanGenerus` model | Cast array pada kolom `varchar(200)` → truncation/error |
| P1-07 | P1 | Otorisasi | `Parameter\PeriodeDesa.php`, `PeriodeJenjangKelompokKurikulum.php` | Kolom `ms_daerah_id` tidak ada & salah resolve kelas `Desa` → fatal untuk scope daerah |
| P1-08 | P1 | Data scope | `Administrasi\Desa\Index`, `Kelompok\Index` | Tidak memfilter data sesuai akses pengguna |
| P1-09 | P1 | Integritas | `trx_penilaian_materi` | Tidak ada unique constraint; `updateOrCreate` rawan duplikasi |
| P2-01 | P2 | Relasi | `Models\Daerah.php`, `Models\Desa.php` | Relasi `ms_desa`/pivot memakai kolom yang tidak ada |
| P2-02 | P2 | Fungsional | `Administrasi\KegiatanGenerus\Report.php` | Model `Kegiatan`/`PresensiKegiatan` tidak ada; kolom salah |
| P2-03 | P2 | Data | `KegiatanGenerus::totalAlfa`, `PresensiKegiatanKartu` | Enum `alpha` vs kode `sakit`; alfa salah hitung |
| P2-04 | P2 | Maintainability | `LaporanKegiatan\Index.php` | Duplikasi `Administrasi\KegiatanGenerus\Index` |
| P2-05 | P2 | Portabilitas | Query `JSON_TABLE` | Membutuhkan MySQL 8+; tidak portable |
| P2-06 | P2 | Dead code | `LAPORAN/*`, `livewire/operasional/laporan-kegiatan/*` | 13 referensi komponen hilang; view orphan |
| P2-07 | P2 | Dead code | 8 komponen | Komponen tidak direferensikan |
| P2-08 | P2 | Keamanan | Route presensi token | Tanpa rate limit/masa berlaku |
| P2-09 | P2 | Debug | `Sistem\Pengguna\Create/Edit` | `dd()` di catch membocorkan error |
| P2-10 | P2 | Validasi | `MateriKurikulum\Index`, import | Baris kosong gagal validasi; upload tanpa batas ukuran |
| P2-11 | P2 | Data | `KegiatanGenerus\Create`, `Sistem\Pengguna\Create` | Hardcode `ms_daerah_id = 1` |
| P2-12 | P2 | UI/UX | Banyak view | Pagination tidak konsisten, `wire:loading` minim, inline style |
| P2-13 | P2 | Keamanan/Privasi | `routes/web.php`, `MonitoringGenerus` | `/monitoring/kegiatan-generus` publik menampilkan data generus & kehadiran tanpa auth |
| P3-01 | P3 | Cleanup | `DashboardController`, `LoginController` | Import model tidak ada |
| P3-02 | P3 | Cleanup | 46 FormRequest, 23 Policy, Controller stub | Tidak dipakai/kosong |
| P3-03 | P3 | Cleanup | `Infaq\Create/Edit`, `Detail` | Import/komponen tidak terpakai |
| P3-04 | P3 | Dokumentasi | `README.md`, `.env.example`, tests | Dokumentasi default, tidak ada contoh env, test hanya example |
| P3-05 | P3 | Konfigurasi | `config/app.php` | `locale = en` untuk UI Indonesia |

### L.2 Detail temuan prioritas tinggi

#### P0-01 — Eskalasi hak akses pada route sistem dan TemanPengurus
- **Kategori:** Keamanan / Otorisasi
- **Lokasi:** `routes/web.php` (grup `auth`, route `/sistem/*` dan `/temanpengurus/*`), `resources/views/template_machine/v_sidebar.blade.php`, `app/Http/Livewire/Sistem/Pengguna/Create.php`
- **Deskripsi:** Route `/sistem/akses-pengguna`, `/sistem/template-pesan`, dan seluruh route `/temanpengurus/*` hanya memakai middleware `auth`. Pembatasan `@can('is-superadmin')`/`@can('view-modul')` hanya menyembunyikan menu. Komponen `Sistem\Pengguna\Create` menerima `peran` bebas (`required|string|max:50`) dan menyimpannya, sehingga user `USER` dapat membuat akun `SUPERADMIN`.
- **Dampak:** Privilege escalation; akses tidak sah ke data pengurus, kegiatan, presensi, infaq, serta manipulasi akun. Risiko keamanan kritis.
- **Rekomendasi:** Terapkan `middleware(['peran:SUPERADMIN'])` pada `/sistem/akses-pengguna` dan `peran:SUPERADMIN,ADMIN` pada `/temanpengurus/*` sesuai kebutuhan; batasi `peran` yang boleh dibuat (hanya SUPERADMIN yang boleh membuat SUPERADMIN/ADMIN); tambahkan `Gate::authorize`/Policy di setiap method mutasi Livewire; jangan mengandalkan `@can` di view.
- **Prioritas:** P0

#### P0-02 — Migrasi tidak sinkron dengan skema database
- **Kategori:** Database / Deployment
- **Lokasi:** `database/migrations/*`, DB `ppgsragenkota`
- **Deskripsi:** 14 migrasi `Pending` meski tabelnya ada; skema DB aktual berbeda dari migration (kolom hilang/berlebih, nama tabel berbeda, indeks pada kolom tidak ada, migration duplikat). `migrate:fresh` akan gagal pada `ms_kegiatan_pengurus` (indeks `target_pengurus`) dan duplikasi `t_r_infaq_penguruses`, serta menghasilkan `users`/`presensi_pengurus` yang tidak dipakai aplikasi.
- **Dampak:** Tidak dapat membangun environment baru/CI; risiko kehilangan data saat migrasi; bug sulit direproduksi.
- **Rekomendasi:** Buat baseline migration baru sesuai skema aktual; perbaiki/hapus migration duplikat; tambahkan unique/index yang hilang; sediakan seeder; dokumentasikan ERD; jalankan `migrate:fresh --seed` di CI.
- **Prioritas:** P0

#### P1-01 — Pembuatan Kegiatan Pengurus selalu gagal
- **Kategori:** Fungsional
- **Lokasi:** `app/Http/Livewire/TemanPengurus/KegiatanPengurus/Create.php`
- **Deskripsi:** `$rules` tidak memuat `tanggal`, tetapi `save()` mengirim `'tanggal' => $this->tanggal` yang default `''`. DB `ms_kegiatan_pengurus.tanggal` NOT NULL.
- **Dampak:** Pengguna tidak dapat menambah kegiatan pengurus; muncul error SQL.
- **Rekomendasi:** Tambahkan `'tanggal' => 'required|date'`, default hari ini, dan pesan validasi.
- **Prioritas:** P1

#### P1-02 — Simpan Template Pesan gagal
- **Kategori:** Fungsional / Data
- **Lokasi:** `app/Http/Livewire/Sistem/TemplatePesan/Create.php`, `app/Models/TemplatePesanGenerus.php`
- **Deskripsi:** `create([... 'status' => 1])` ke tabel `template_pesan_generus` yang tidak punya kolom `status`. Saat edit, `$this->fill()` tidak mengisi `template_pesan_generus_id` karena tidak ada di `$fillable`, sehingga `findOrFail(null)`.
- **Dampak:** Template baru tidak bisa disimpan; edit template error.
- **Rekomendasi:** Hapus `status` dari payload/fillable, atau tambahkan kolom via migration; set PK secara eksplisit (`$this->template_pesan_generus_id = ...`), bukan lewat `fill()`; hapus accessor `scope` atau tambahkan kolom `scope`.
- **Prioritas:** P1

#### P1-03 — Simpan Penilaian Kurikulum gagal
- **Kategori:** Fungsional / Integritas
- **Lokasi:** `app/Http/Livewire/PenilaianKurikulum/Evaluation.php`
- **Deskripsi:** `updateOrCreate` mengirim `'status' => 'draft'`, sedangkan `trx_penilaian_materi` tidak punya kolom `status`. Tabel juga tidak memiliki unique constraint untuk kunci `updateOrCreate`.
- **Dampak:** Penilaian tidak dapat disimpan; bila kolom ditambahkan tanpa unique, data bisa ganda.
- **Rekomendasi:** Hapus `status` atau tambahkan kolom; tambahkan unique `(ms_kelompok_id, ms_periode_kurikulum_id, ms_jenjang_kurikulum_id, ms_materi_kurikulum_id)`.
- **Prioritas:** P1

#### P1-04 — Pembuatan Pengurus gagal tanpa kelompok
- **Kategori:** Fungsional / Validasi
- **Lokasi:** `app/Http/Livewire/TemanPengurus/Pengurus/Create.php`
- **Deskripsi:** Rule `ms_kelompok_id` dikomentari; DB `ms_pengurus.ms_kelompok_id` NOT NULL. `ms_desa_id` divalidasi tetapi tidak dikirim ke `create()`.
- **Dampak:** Jika pengguna tidak memilih kelompok, insert gagal; validasi desa menyesatkan.
- **Rekomendasi:** Wajibkan `ms_kelompok_id` dan hapus validasi `ms_desa_id`, atau simpan `ms_desa_id` bila kolom ditambahkan.
- **Prioritas:** P1

#### P1-05 — Enum jenjang tidak konsisten
- **Kategori:** Validasi
- **Lokasi:** `app/Http/Livewire/Administrasi/KegiatanGenerus/Create.php`, `Edit.php`; enum `ms_kegiatan_generus.jenjang`
- **Deskripsi:** Rule memakai `pra_remaja`, enum DB memakai `pra_nikah`. Opsi UI yang mengirim `pra_nikah` akan gagal validasi.
- **Dampak:** Tidak bisa membuat kegiatan untuk jenjang pra nikah.
- **Rekomendasi:** Samakan nilai (gunakan `pra_nikah`) di rule, UI, dan model.
- **Prioritas:** P1

#### P1-06 — Cast array pada kolom varchar(200)
- **Kategori:** Data
- **Lokasi:** `app/Models/KegiatanGenerus.php`, `ms_kegiatan_generus.hari_rutin/jadwal_khusus`
- **Deskripsi:** Model meng-cast `array` (disimpan JSON), tetapi kolom `varchar(200)`. `jadwal_khusus` berisi objek tanggal+waktu; beberapa jadwal mudah melebihi 200 karakter.
- **Dampak:** `Data too long`/truncation; jadwal khusus hilang/rusak.
- **Rekomendasi:** Ubah kolom menjadi `json`/`text`, atau normalisasi ke tabel jadwal terpisah.
- **Prioritas:** P1

#### P1-07 — Parameter kurikulum fatal untuk scope daerah
- **Kategori:** Fungsional / Relasi
- **Lokasi:** `app/Http/Livewire/Parameter/PeriodeDesa.php`, `app/Http/Livewire/Parameter/PeriodeJenjangKelompokKurikulum.php`
- **Deskripsi:** `PeriodeDesa` memfilter `ms_desa.ms_daerah_id` yang tidak ada. `PeriodeJenjangKelompokKurikulum` memanggil `Desa::query()` tanpa import model sehingga mengarah ke komponen Livewire `Parameter\Desa`.
- **Dampak:** Halaman Laporan/Monitoring KBM error untuk pengguna dengan akses `daerah`.
- **Rekomendasi:** Tambahkan `use App\Models\Desa;` dan sesuaikan filter daerah (mis. melalui `ms_akses_pengguna`/relasi yang valid, atau tambahkan kolom `ms_daerah_id` bila memang dibutuhkan).
- **Prioritas:** P1

#### P1-08 — Scoping data tidak konsisten
- **Kategori:** Otorisasi data
- **Lokasi:** `app/Http/Livewire/Administrasi/Desa/Index.php`, `Administrasi/Kelompok/Index.php`
- **Deskripsi:** `Parameter\Desa` membatasi desa sesuai akses, tetapi daftar desa/kelompok pada halaman administrasi menampilkan seluruh data.
- **Dampak:** Kebocoran data lintas desa/kelompok untuk pengguna non-superadmin.
- **Rekomendasi:** Terapkan query scope yang sama (`getDesaQuery`) di semua daftar, atau gunakan Policy/global scope.
- **Prioritas:** P1

#### P1-09 — Tidak ada unique constraint penilaian
- **Kategori:** Integritas data
- **Lokasi:** tabel `trx_penilaian_materi`, `PenilaianKurikulum\Evaluation`
- **Deskripsi:** `updateOrCreate` memakai 4 kolom kunci tanpa unique index.
- **Dampak:** Duplikasi baris penilaian saat race condition/retry.
- **Rekomendasi:** Tambahkan unique index dan tangani `UniqueConstraintViolationException`.
- **Prioritas:** P1

### L.3 Detail temuan prioritas menengah/rendah (ringkas)

- **P2-01:** Perbaiki relasi `Daerah::ms_desa` dan `Desa::ms_pengguna` agar sesuai skema (`scope_id`/`scope_type` atau tambahkan kolom).
- **P2-02:** Hapus/refactor `Administrasi\KegiatanGenerus\Report` atau arahkan ke `KegiatanGenerus`/`PresensiKegiatanGenerus` dan `ms_kegiatan_generus_id`.
- **P2-03:** Samakan status kehadiran (`alpha`), hapus `sakit`; hitung alfa sebagai target - hadir - izin.
- **P2-04:** Satukan `LaporanKegiatan\Index` dengan `Administrasi\KegiatanGenerus\Index` (parameter berbeda) untuk menghindari drift.
- **P2-05:** Ganti `JSON_TABLE` dengan query portable atau dokumentasikan syarat MySQL 8+.
- **P2-06/P2-07:** Hapus view orphan `LAPORAN/*` dan `livewire/operasional/laporan-kegiatan/*`, serta komponen tak terpakai, atau lengkapi kelasnya bila akan diaktifkan.
- **P2-08:** Tambahkan `throttle` dan masa berlaku token pada route presensi publik.
- **P2-09:** Ganti `dd()` dengan log + notifikasi ramah pengguna.
- **P2-10:** Gunakan `validate()` penuh pada `MateriKurikulum` dan batasi ukuran file import (mis. `max:2048`).
- **P2-11:** Hapus hardcode `ms_daerah_id = 1`; ambil dari konteks pengguna/daerah aktif.
- **P2-12:** Standarkan pagination, tambahkan `wire:loading`, kurangi inline style.
- **P2-13:** Tentukan kebijakan akses `/monitoring/kegiatan-generus`; bila bukan untuk publik, lindungi dengan `auth`/token dan batasi kolom yang diekspos.
- **P3-01:** Hapus import model yang tidak ada di `DashboardController` dan `LoginController`.
- **P3-02:** Hapus/isi FormRequest, Policy, dan Controller stub yang tidak dipakai.
- **P3-03:** Hapus `Infaq\Create/Edit` dan import tak terpakai.
- **P3-04:** Tulis README proyek, tambahkan `.env.example`, dan test fitur inti.
- **P3-05:** Set `locale = id` atau sediakan terjemahan.

---

## M. Verification Checklist

Checklist yang dapat dijalankan setelah perbaikan (saat ini read-only, belum dijalankan sebagai mutasi):

- [ ] `php -l` pada seluruh file `app/` tanpa error.
- [ ] `php artisan route:list` menampilkan route tanpa duplikasi/konflik dan middleware sesuai peran.
- [ ] `php artisan migrate:fresh --seed` berhasil pada DB kosong (setelah baseline migration diperbaiki).
- [ ] `php artisan migrate:status` seluruhnya `Ran` dan konsisten dengan skema.
- [ ] Uji login `SUPERADMIN`, `ADMIN`, `USER`; pastikan `USER` mendapat 403 pada `/sistem/akses-pengguna` dan `/temanpengurus/*`.
- [ ] Uji CRUD: Desa, Kelompok, Generus, Kegiatan Generus (sekali/rutin/khusus), Presensi (manual & kartu), Infaq.
- [ ] Uji CRUD TemanPengurus: Pengurus (dengan/tanpa kelompok), Kegiatan Pengurus, Presensi, Infaq, Dapukan, Penempatan.
- [ ] Uji Kurikulum: Periode, Jenjang, Aspek, Materi, Penilaian, Monitoring, Laporan KBM.
- [ ] Uji Template Pesan: buat baru, edit, reload halaman.
- [ ] Uji import/export Generus dan import kartu; validasi file salah/oversize.
- [ ] Uji laporan: Kegiatan (event/rutin/khusus), Kehadiran, Monitoring.
- [ ] Verifikasi tidak ada `dd(`, `dump(`, `var_dump(` di kode produksi.
- [ ] Verifikasi tidak ada referensi komponen Livewire yang hilang pada halaman aktif.
- [ ] Verifikasi kolom yang ditulis model benar-benar ada di DB (status, scope, ms_daerah_id, ms_kegiatan_generus_id).
- [ ] Jalankan test: `php artisan test` (setelah menambah test fitur inti).
- [ ] Jalankan formatter: `vendor/bin/pint --test`.
- [ ] Audit log/error: pastikan `APP_DEBUG=false` di produksi dan tidak ada pesan SQL terekspos.
- [ ] Review N+1 pada daftar besar (gunakan `DB::listen`/Telescope).
- [ ] Review indeks untuk query laporan (`presensi_*`, `tr_infaq*`, `trx_penilaian_materi`).

---

### Catatan penutup
Audit ini tidak mengubah kode, route, migration, seeder, maupun `.env`. Seluruh temuan berasal dari pembacaan statis dan introspeksi skema read-only. Prioritas perbaikan yang disarankan: **P0-01 (otorisasi) → P0-02 (migration) → P1-01..P1-09**, kemudian bersihkan dead code dan tingkatkan test/CI.
