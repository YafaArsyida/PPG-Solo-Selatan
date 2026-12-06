# Phase 2 - UI/UX Standardization (Modul Administrasi)

| Item | Nilai |
|---|---|
| Aplikasi | `ppg-sragen-kota` |
| Stack | Laravel `10.48.25`, Livewire `2.12.8`, Bootstrap/Velzon, Remix Icon |
| Tanggal | 2026-12-05 |
| Status | Selesai (verifikasi statis) |
| Basis | `docs/audit-temangenerus.md`, `docs/refactoring/phase-01-security.md` |
| Prinsip | Hanya tampilan/UX; tidak mengubah business logic, query bisnis, relasi, validasi, atau skema DB |

## 1. Ringkasan Eksekutif

Phase 2 menyeragamkan tampilan modul `Administrasi` (Desa, Kelompok, Generus, Kegiatan Generus) mengikuti standar UI TemanGenerus:

- Card utama `border-0 shadow-sm rounded-4` dan hierarki page title/breadcrumb → filter → konten.
- Filter memiliki tombol `Reset Filter` dan filter tetap terjaga saat pagination.
- Tabel responsif dengan pagination Bootstrap, empty state, badge status, dan tombol aksi konsisten.
- Modal CRUD memakai `modal-dialog-scrollable`, tombol submit memiliki loading inline (`Menyimpan...`, `Memperbarui...`, `Menghapus...`), dan `wire:loading.attr="disabled"`.
- Detail modal menampilkan loading `Memuat data...` saat data diambil.

Verifikasi statis:

- `php -l` lulus untuk 4 komponen Livewire yang berubah.
- `php artisan view:clear` dan `php artisan view:cache` berhasil (seluruh Blade terkompilasi).
- Pemeriksaan teks mengonfirmasi kolom kegiatan menjadi 7 dan `exportCols` sudah disesuaikan.

Keterbatasan: verifikasi visual browser (desktop/mobile) belum dilakukan pada sesi ini.

## 2. Ruang Lingkup dan Batasan

### Termasuk ruang lingkup

- `resources/views/ADMINISTRASI/{desa-kelompok,generasi-penerus,kegiatan-generus}/v_index.blade.php`.
- `resources/views/livewire/administrasi/{desa,kelompok,generus,kegiatan-generus}/*`.
- State filter/pagination minimal pada komponen Livewire terkait.
- Standar visual: card, filter, tabel, pagination, empty state, badge, modal, dan loading.

### Tidak termasuk ruang lingkup    

- Perubahan query bisnis, aturan otorisasi/data scope, validasi, dan relasi model.
- Perubahan struktur database/migrasi.
- Perbaikan bug fungsional di luar tampilan.
- Redesain alur bisnis atau penambahan fitur baru.

## 3. Standar UI yang Diterapkan

| Elemen | Standar |
|---|---|
| Card utama | `card border-0 shadow-sm rounded-4` |
| Header halaman | `page-title-box` + `h4` + breadcrumb `Administrasi` |
| Filter | Baris `row g-2 align-items-end`, label, input/select, tombol `Reset Filter` |
| Tombol primer | `btn btn-primary rounded-pill px-4` |
| Tombol netral | `btn btn-light border rounded-pill` |
| Tabel | `table align-middle table-nowrap mb-0`, header `text-uppercase fw-semibold` |
| Pagination | `$data->links()` dengan `$paginationTheme = 'bootstrap'` |
| Empty state | Ikon Remix, pesan kosong, dan `colspan` sesuai jumlah kolom |
| Badge | `match` untuk warna status/gender (`success`, `warning`, `danger`, `secondary`) |
| Modal | `wire:ignore.self`, `modal-dialog-scrollable`, `border-0 shadow-lg rounded-4 overflow-hidden` |
| Loading aksi | Spinner inline + teks, `wire:loading`/`wire:loading.remove` + `wire:target`, tombol disabled saat proses |
| Loading data | Overlay `wire:loading.flex` di area tabel/modal body, teks `Memuat data...` |

Keputusan: spinner besar/skeleton tidak dipakai untuk CRUD; loading cukup inline agar tidak menggeser layout.

Catatan modal: `<form>` yang membungkus `modal-body` + `modal-footer` diberi `d-flex flex-column overflow-hidden` agar `modal-dialog-scrollable` benar-benar membuat body dapat di-scroll (tanpa class ini body terpotong oleh `overflow-hidden` milik `modal-content`).

## 4. Perubahan Implementasi

### 4.1 Komponen Livewire (state filter/pagination)

File:

- `app/Http/Livewire/Administrasi/Desa/Index.php`
- `app/Http/Livewire/Administrasi/Kelompok/Index.php`
- `app/Http/Livewire/Administrasi/Generus/Index.php`
- `app/Http/Livewire/Administrasi/KegiatanGenerus/Index.php`

Perubahan:

| Komponen | Perubahan |
|---|---|
| `Desa\Index` | Tambah `WithPagination`, `$paginationTheme='bootstrap'`, `updatingSearch()` → `resetPage()`, `resetFilter()` (search kosong), render `orderBy('nama_desa')->paginate(10)`. |
| `Kelompok\Index` | Tambah `resetFilter()` (search kosong, `selectedDesa=null`, `activeTab='semua'`). |
| `Generus\Index` | Tambah `updating($property)` → `resetPage()` untuk properti selain `page`; `resetFilter()` (search, gender, `status_generus='sambung'`, jenjang, `activeTab='semua'`, `resetPage()`). |
| `KegiatanGenerus\Index` | Tambah `resetFilter()` (search, tipe, kelompok, jenjang, periode bulan berjalan, `loadKelompok()`, `resetPage()`). |

Catatan: `KegiatanGenerus` sudah memiliki `updating()` yang reset page. `resetTanggal()` yang lama tetap dipertahankan untuk kompatibilitas tombol periode.

### 4.2 Halaman wrapper

File:

- `resources/views/template_machine/v_head.blade.php`
- `resources/views/ADMINISTRASI/generasi-penerus/v_index.blade.php`
- `resources/views/ADMINISTRASI/kegiatan-generus/v_index.blade.php`

Perubahan:

- Menambahkan `@livewireStyles` di `v_head.blade.php`. Sebelumnya hanya `@livewireScripts` yang ada, sehingga CSS bawaan Livewire untuk menyembunyikan elemen `wire:loading` tidak dimuat dan overlay `Memuat data...` tampil terus.
- Menyeragamkan header menjadi `page-title-box` dengan `h4` dan breadcrumb `Administrasi > ...`.
- Menjaga `@livewire('parameter.desa')` di sisi kanan header.
- Menyeragamkan `container-fluid` dengan `style="max-width: 100%"`.
- `desa-kelompok/v_index.blade.php` sudah sesuai standar dan tidak diubah strukturnya.

### 4.3 Desa

File:

- `livewire/administrasi/desa/index.blade.php`
- `livewire/administrasi/desa/create.blade.php`, `edit.blade.php`, `detail.blade.php`, `delete.blade.php`

Perubahan:

- Index: card standar, filter dengan tombol `Reset Filter` + `Tambah Desa`, overlay loading area data, tabel `No / Informasi Desa / Aksi` (Detail, Edit, Hapus), empty state, info jumlah data, dan pagination.
- Modal create/edit: `modal-dialog-scrollable`; tombol simpan/perbarui punya loading inline.
- Modal detail: `modal-dialog-scrollable` + loading `Memuat data...` (`wire:target="detailDesa"`).
- Modal delete: `modal-dialog-scrollable` + konfirmasi loading (`wire:target="deleteDesa"`).

### 4.4 Kelompok

File:

- `livewire/administrasi/kelompok/index.blade.php`
- `livewire/administrasi/kelompok/data.blade.php`
- `livewire/administrasi/kelompok/create.blade.php`, `edit.blade.php`, `detail.blade.php`, `delete.blade.php`

Perubahan:

- Index: baris filter dirapikan (search, `Reset Filter`, `Tambah Desa`), overlay loading pada area tab konten.
- `data.blade.php`: card item `border-1` → `border-0`, ukuran ikon inline `style="font-size: 48px;"` → `fs-1`.
- Modal create/edit/detail/delete: `modal-dialog-scrollable` + loading inline sesuai aksi.
- **Keputusan:** Kelompok tidak diberi pagination karena tab per-desa dibangun dari kumpulan data penuh; memecahnya berisiko mengubah perilaku tab. Ini dicatat sebagai limitasi, bukan regresi.

### 4.5 Generus

File:

- `livewire/administrasi/generus/index.blade.php`
- `livewire/administrasi/generus/data.blade.php`
- `livewire/administrasi/generus/create.blade.php`, `edit.blade.php`, `detail.blade.php`, `delete.blade.php`
- `livewire/administrasi/generus/import.blade.php`, `import-kartu.blade.php`

Perubahan:

- Index: filter dirapikan (search, status, gender, jenjang, `Reset Filter`), overlay loading tab konten, tombol export diberi loading `Menyiapkan...` (`wire:target="exportExcel"`).
- `data.blade.php`: rewrite tabel menjadi 9 kolom (`No, Generus, L/P, Status, Kontak, Kelompok, Usia, Jenjang, Aksi`); kolom Hapus terpisah dihapus dan digabung ke Aksi; badge gender/status; `wire:key`; empty state `colspan=9`; info pagination + `$listGenerus->links()`.
- Modal create/edit/detail/delete: `modal-dialog-scrollable` + loading inline.
- Import: `modal-dialog-scrollable`, loading baca file (`wire:target="file_import"`), loading simpan (`wire:target="importGenerus"`).
- Import kartu: `modal-dialog-scrollable`, loading unduh template (`wire:target="exportKartuGenerus"`), loading simpan (`wire:target="saveChanges"`).

### 4.6 Kegiatan Generus

File:

- `livewire/administrasi/kegiatan-generus/index.blade.php`
- `livewire/administrasi/kegiatan-generus/create.blade.php`, `edit.blade.php`, `detail.blade.php`, `delete.blade.php`

Perubahan:

- Index: tambah baris `Reset Filter` (search, tipe, kelompok, jenjang, periode; `wire:target` mencakup semua filter terkait), overlay loading area tabel.
- Tabel: kolom Hapus terpisah dihapus dan digabung ke Aksi; kolom final `No, Jadwal, Kegiatan, Peserta, Level, Tempat, Aksi` (7 kolom), `colspan=7` untuk empty state, `wire:key` per baris.
- Export JS: `exportCols` disesuaikan dari `[0,2,3,4,5,6]` menjadi `[0,1,2,3,4,5]` karena pergeseran kolom.
- Modal create/edit: `modal-dialog-scrollable` + loading inline.
- Modal detail: loading `Memuat data...` (`wire:target="KegiatanDetail"`), tetap dalam `modal-dialog-scrollable`.
- Modal delete: `modal-dialog-scrollable` + konfirmasi loading.

## 5. Verifikasi dan Bukti

### 5.1 Syntax PHP

Perintah:

```powershell
php -l app\Http\Livewire\Administrasi\Desa\Index.php
php -l app\Http\Livewire\Administrasi\Kelompok\Index.php
php -l app\Http\Livewire\Administrasi\Generus\Index.php
php -l app\Http\Livewire\Administrasi\KegiatanGenerus\Index.php
```

Hasil:

```text
No syntax errors detected in app\Http\Livewire\Administrasi\Desa\Index.php
No syntax errors detected in app\Http\Livewire\Administrasi\Kelompok\Index.php
No syntax errors detected in app\Http\Livewire\Administrasi\Generus\Index.php
No syntax errors detected in app\Http\Livewire\Administrasi\KegiatanGenerus\Index.php
```

### 5.2 Kompilasi Blade

Perintah:

```powershell
php artisan view:clear
php artisan view:cache
```

Hasil:

```text
INFO  Compiled views cleared successfully.
INFO  Blade templates cached successfully.
```

### 5.3 Pemeriksaan kolom dan export

Pemeriksaan teks pada `kegiatan-generus/index.blade.php`:

- Tidak ditemukan lagi `colspan="8"`.
- `exportCols = [0,1,2,3,4,5]` sesuai 7 kolom.
- `KegiatanDelete` hanya muncul di kolom Aksi.

### 5.4 Yang belum diverifikasi

- Tampilan nyata di browser desktop/tablet/mobile.
- Perilaku modal saat data besar (scroll) dan fokus keyboard.
- Uji klik end-to-end (create/edit/delete/import) setelah perubahan visual.
- Kontras warna dan aksesibilitas (WCAG) secara formal.

## 6. Dampak, Risiko, dan Regresi

### Dampak yang diharapkan

- Tampilan antar halaman administrasi konsisten.
- Filter lebih mudah direset dan tidak kembali ke halaman kosong saat pagination.
- Aksi pada tabel lebih ringkas dan loading terlihat jelas.
- Modal panjang dapat di-scroll tanpa memotong footer/aksi.

### Risiko regresi

- Perubahan indeks kolom kegiatan membuat `exportCols` wajib sinkron; jika kolom ditambah/dikurangi lagi, indeks harus diperbarui.
- `wire:loading.flex` pada overlay tabel mengandalkan `position-relative` container; perubahan struktur card dapat membuat overlay tidak menutup area dengan benar.
- Penambahan `wire:loading.attr="disabled"` pada tombol dapat mencegah double-submit; pastikan target method tetap sama saat refactor.
- `resetFilter()` Generus mengembalikan status ke default `sambung`; ini disengaja, bukan nilai kosong.
- Kelompok tanpa pagination tetap menjadi perbedaan perilaku yang disengaja.

### Perilaku yang perlu dipantau

- Apakah `resetFilter()` Kegiatan perlu juga mereset `status`/`scope` jika kelak filter itu ditampilkan di UI.
- Apakah `resetTanggal()` masih dipakai setelah `Reset Filter` ditambahkan; jika tidak, dapat dibersihkan di phase berikutnya.
- Konsistensi gaya modal delete (konfirmasi) terhadap standar header modal CRUD.

## 7. Keputusan dan Limitasi

| Topik | Keputusan | Alasan |
|---|---|---|
| Pagination Desa | `paginate(10)` | Data desa dapat bertambah; tabel tetap ringkas. |
| Pagination Kelompok | Tidak diterapkan | Tab per-desa memakai data penuh; memecah halaman berisiko mengubah perilaku tab. |
| Filter Generus default | `status_generus='sambung'` | Mempertahankan perilaku filter awal yang sudah ada. |
| Modal delete | Tetap pola konfirmasi (ikon + ringkasan) | Sudah sesuai pola Velzon; perubahan header berisiko tanpa nilai UX signifikan. |
| Loading CRUD | Inline, bukan spinner layar penuh | Menjaga konteks dan mencegah layout shift. |

## 8. Rekomendasi dan Langkah Berikutnya

1. Lakukan uji visual browser (desktop, tablet, mobile) untuk semua halaman dan modal.
2. Uji end-to-end create/edit/delete/import setelah perubahan tampilan.
3. Pertimbangkan mengekstrak komponen Blade bersama untuk header modal, tombol loading, dan empty state agar tidak duplikatif.
4. Pertimbangkan pagination Kelompok berbasis server dengan tetap mempertahankan tab jika diperlukan.
5. Tambahkan automated UI/smoke test untuk memastikan `wire:target` dan tombol aksi tidak putus saat refactor.
6. Bersihkan `resetTanggal()` bila sudah tidak dipakai setelah `Reset Filter` tersedia.
7. Lanjutkan phase UI/UX ke modul di luar `Administrasi` dengan pola yang sama.
