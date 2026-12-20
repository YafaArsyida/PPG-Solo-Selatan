<?php

namespace App\Http\Livewire\Operasional\PresensiKegiatan;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\Kegiatan;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;
use App\Models\PresensiKegiatanGenerus;
use App\Services\KoreksiPresensiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use AuthorizesDataScope;
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $selectedDesa = null;

    public $searchGenerus = '';

    public $kelompokGenerus = '';

    public $genderGenerus = '';

    public $jenjangUsia = '';

    public $token;

    public $kegiatanId;

    public $editMode = false;

    public $kegiatan;

    public $tanggalPresensi;

    public $listTanggalKhusus = [];

    public $presensiMap = [];

    public $listKelompok = [];

    public $listDesa = [];

    public function mount($token = null, $kegiatanId = null, $editMode = false)
    {
        $this->token = $token;
        $this->kegiatanId = $kegiatanId;
        $this->editMode = (bool) $editMode;

        if ($this->editMode) {
            $this->ensureEditModeAuthorized($this->kegiatanId);

            $this->kegiatan = KegiatanGenerus::with([
                'ms_desa',
                'ms_kelompok',
            ])
                ->where('ms_kegiatan_generus_id', $this->kegiatanId)
                ->where('status', 'selesai')
                ->firstOrFail();

            $this->tanggalPresensi = $this->resolveDefaultTanggalEdit();
        } else {
            $this->kegiatan = KegiatanGenerus::with([
                'ms_desa',
                'ms_kelompok',
            ])
                ->where('token', $token)
                ->where('status', 'aktif')
                ->firstOrFail();

            $this->tanggalPresensi = today()->format('Y-m-d');
        }

        $this->jenjangUsia = $this->kegiatan->jenjang;

        $this->loadDesa();

        $this->loadKelompok();

        $this->loadPresensiMap();
    }

    protected function resolveDefaultTanggalEdit(): string
    {
        if ($this->kegiatan->tipe_kegiatan === 'sekali' && $this->kegiatan->tanggal) {
            return Carbon::parse($this->kegiatan->tanggal)->format('Y-m-d');
        }

        if ($this->kegiatan->tipe_kegiatan === 'khusus') {
            $this->listTanggalKhusus = collect($this->kegiatan->jadwal_khusus ?? [])
                ->pluck('tanggal')
                ->filter()
                ->map(fn ($tgl) => Carbon::parse($tgl)->format('Y-m-d'))
                ->unique()
                ->sort()
                ->values()
                ->all();

            if (! empty($this->listTanggalKhusus)) {
                return $this->listTanggalKhusus[0];
            }
        }

        return today()->format('Y-m-d');
    }

    protected function ensureEditModeAuthorized($kegiatanId): void
    {
        $user = Auth::user();

        abort_unless(
            $user && in_array($user->peran, ['SUPERADMIN', 'ADMIN'], true),
            403
        );

        $this->ensureKegiatanManageable($kegiatanId);
    }

    public function updatedTanggalPresensi()
    {
        $this->loadPresensiMap();
    }

    /**
     * Query desa yang boleh diakses.
     * Guest (tanpa login) boleh melihat seluruh desa karena halaman
     * presensi bersifat publik lewat token kegiatan.
     */
    protected function getDesaQuery()
    {
        $user = Auth::user();

        if (! $user || $user->peran === 'SUPERADMIN') {
            return Desa::query();
        }

        $aksesPengguna = $user->ms_akses_pengguna;

        if ($aksesPengguna->isEmpty()) {
            return Desa::query()->whereRaw('1 = 0');
        }

        // Memiliki akses seluruh daerah
        if ($aksesPengguna->contains('scope_type', 'daerah')) {
            return Desa::query();
        }

        $query = Desa::query();

        $query->where(function ($q) use ($aksesPengguna) {
            foreach ($aksesPengguna as $akses) {
                switch ($akses->scope_type) {
                    case 'desa':
                        $q->orWhere('ms_desa_id', $akses->scope_id);
                        break;

                    case 'kelompok':
                        $q->orWhereIn(
                            'ms_desa_id',
                            Kelompok::query()
                                ->where('ms_kelompok_id', $akses->scope_id)
                                ->pluck('ms_desa_id')
                        );
                        break;
                }
            }
        });

        return $query;
    }

    protected function loadDesa()
    {
        // Parameter desa hanya relevan untuk kegiatan berscope daerah
        if ($this->kegiatan->scope !== 'daerah') {
            $this->listDesa = collect();
            $this->selectedDesa = null;

            return;
        }

        $this->listDesa = $this->getDesaQuery()
            ->orderBy('nama_desa')
            ->get();

        // Pertahankan pilihan bila masih valid, jika tidak pakai desa pertama
        if (! $this->selectedDesa || ! $this->listDesa->contains('ms_desa_id', $this->selectedDesa)
        ) {
            $this->selectedDesa = optional($this->listDesa->first())->ms_desa_id;
        }
    }

    public function updatedSelectedDesa()
    {
        // reset filter kelompok karena desa berubah
        $this->kelompokGenerus = null;

        // reset pagination
        $this->resetPage();

        // reload dropdown kelompok
        $this->loadKelompok();
    }

    protected function loadKelompok()
    {
        $query = Kelompok::query();

        // SCOPE DAERAH → pakai parameter desa
        if ($this->kegiatan->scope === 'daerah' && $this->selectedDesa) {
            $query->where('ms_desa_id', $this->selectedDesa);
        }

        // SCOPE DESA
        if ($this->kegiatan->scope === 'desa') {
            $query->where('ms_desa_id', $this->kegiatan->ms_desa_id);
        }

        // SCOPE KELOMPOK
        if ($this->kegiatan->scope === 'kelompok') {
            $query->where('ms_kelompok_id', $this->kegiatan->ms_kelompok_id);
        }

        $this->listKelompok = $query
            ->orderBy('nama_kelompok')
            ->get();
    }

    public function getListGenerusProperty()
    {
        return Generus::with(['ms_kelompok.ms_desa'])
            ->where('status_generus', 'sambung')

            ->when(
                $this->searchGenerus,
                fn ($q) => $q->where('nama_generus', 'like', "%{$this->searchGenerus}%")
            )

            ->when(
                $this->kelompokGenerus,
                fn ($q) => $q->where('ms_kelompok_id', $this->kelompokGenerus)
            )

            ->when(
                $this->genderGenerus,
                fn ($q) => $q->where('jenis_kelamin', $this->genderGenerus)
            )

            // scope daerah
            ->when(
                $this->kegiatan->scope === 'daerah' && $this->selectedDesa,
                fn ($q) => $q->whereHas(
                    'ms_kelompok',
                    fn ($k) => $k->where('ms_desa_id', $this->selectedDesa)
                )
            )

            // scope desa
            ->when(
                $this->kegiatan->scope === 'desa',
                fn ($q) => $q->whereHas(
                    'ms_kelompok',
                    fn ($k) => $k->where('ms_desa_id', $this->kegiatan->ms_desa_id)
                )
            )

            // scope kelompok
            ->when(
                $this->kegiatan->scope === 'kelompok',
                fn ($q) => $q->where('ms_kelompok_id', $this->kegiatan->ms_kelompok_id)
            )

            ->orderBy('nama_generus')

            ->paginate(50);
    }

    protected function loadPresensiMap()
    {
        $query = PresensiKegiatanGenerus::query()
            ->where('ms_kegiatan_generus_id', $this->kegiatan->ms_kegiatan_generus_id);

        if (! ($this->editMode && $this->kegiatan->tipe_kegiatan === 'sekali')) {
            $query->whereDate('tanggal_presensi', $this->tanggalPresensi);
        }

        $this->presensiMap = $query
            ->orderBy('presensi_kegiatan_generus_id')
            ->pluck('status_hadir', 'ms_generus_id')
            ->toArray();
    }

    public function updatedSearchGenerus()
    {
        $this->resetPage();
    }

    public function updatedKelompokGenerus()
    {
        $this->resetPage();
    }

    public function updatedGenderGenerus()
    {
        $this->resetPage();
    }

    public function hadir($generusId)
    {
        if ($this->editMode) {
            $this->ensureEditModeAuthorized($this->kegiatan->ms_kegiatan_generus_id);
            $this->ensureGenerusAccessible($generusId);
            abort_unless($this->kegiatan->status === 'selesai', 403);

            $tanggal = $this->kegiatan->tipe_kegiatan === 'sekali' ? null : $this->tanggalPresensi;
            app(KoreksiPresensiService::class)->ubahStatus($this->kegiatan, (int) $generusId, 'hadir', $tanggal);

            $this->presensiMap[$generusId] = 'hadir';
            $this->dispatchBrowserEvent('alertify-success', [
                'message' => 'Generus hadir berhasil diperbarui',
            ]);

            return;
        }

        $lokasi = $this->kegiatan->lokasi_final;

        $presensi = PresensiKegiatanGenerus::firstOrCreate(
            [
                'ms_kegiatan_generus_id' => $this->kegiatan->ms_kegiatan_generus_id,
                'ms_generus_id' => $generusId,
                'tanggal_presensi' => $this->tanggalPresensi,
                // 'tanggal_presensi' => today(),
            ],
            [
                'waktu_hadir' => now(),
                'status_hadir' => 'hadir',
                'verifikasi' => 'manual',

                // snapshot lokasi
                'tempat' => $lokasi['tempat'],
                'alamat' => $lokasi['alamat'],
                'peta' => $lokasi['peta'],
            ]
        );

        if ($presensi->wasRecentlyCreated) {

            // OPTIMISTIC UPDATE
            $this->presensiMap[$generusId] = 'hadir';

            $this->dispatchBrowserEvent('alertify-success', [
                'message' => 'Generus hadir berhasil dicatat',
            ]);
        } else {

            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Presensi sudah ada',
            ]);
        }
    }

    public function izin($generusId)
    {
        if ($this->editMode) {
            $this->ensureEditModeAuthorized($this->kegiatan->ms_kegiatan_generus_id);
            $this->ensureGenerusAccessible($generusId);
            abort_unless($this->kegiatan->status === 'selesai', 403);

            $tanggal = $this->kegiatan->tipe_kegiatan === 'sekali' ? null : $this->tanggalPresensi;
            app(KoreksiPresensiService::class)->ubahStatus($this->kegiatan, (int) $generusId, 'izin', $tanggal);

            $this->presensiMap[$generusId] = 'izin';
            $this->dispatchBrowserEvent('alertify-success', [
                'message' => 'Generus izin berhasil diperbarui',
            ]);

            return;
        }

        $presensi = PresensiKegiatanGenerus::firstOrCreate(
            [
                'ms_kegiatan_generus_id' => $this->kegiatan->ms_kegiatan_generus_id,
                'ms_generus_id' => $generusId,
                'tanggal_presensi' => $this->tanggalPresensi,
                // 'tanggal_presensi' => today(),
            ],
            [
                'status_hadir' => 'izin',
                'verifikasi' => 'manual',
                'deskripsi' => 'Izin',
            ]
        );

        if ($presensi->wasRecentlyCreated) {

            $this->presensiMap[$generusId] = 'izin';

            $this->dispatchBrowserEvent('alertify-success', [
                'message' => 'Generus izin berhasil dicatat',
            ]);
        }
    }

    public function batalPresensi($generusId)
    {
        if ($this->editMode) {
            $this->ensureEditModeAuthorized($this->kegiatan->ms_kegiatan_generus_id);
            $this->ensureGenerusAccessible($generusId);
            abort_unless($this->kegiatan->status === 'selesai', 403);

            $tanggal = $this->kegiatan->tipe_kegiatan === 'sekali' ? null : $this->tanggalPresensi;
            app(KoreksiPresensiService::class)->ubahStatus($this->kegiatan, (int) $generusId, 'alfa', $tanggal);

            unset($this->presensiMap[$generusId]);
            $this->dispatchBrowserEvent('alertify-success', [
                'message' => 'Presensi berhasil dibatalkan',
            ]);

            return;
        }

        PresensiKegiatanGenerus::where(
            'ms_kegiatan_generus_id',
            $this->kegiatan->ms_kegiatan_generus_id
        )
            ->where('ms_generus_id', $generusId)
            ->whereDate('tanggal_presensi', $this->tanggalPresensi)
            ->delete();

        unset($this->presensiMap[$generusId]);

        $this->dispatchBrowserEvent('alertify-success', [
            'message' => 'Presensi berhasil dibatalkan',
        ]);
    }

    public function render()
    {
        return view('livewire.operasional.presensi-kegiatan.index');
    }
}
