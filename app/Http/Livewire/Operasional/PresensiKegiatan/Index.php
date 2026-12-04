<?php

namespace App\Http\Livewire\Operasional\PresensiKegiatan;

use App\Models\Desa;
use App\Models\Generus;
use App\Models\Kegiatan;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;
use App\Models\PresensiKegiatanGenerus;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $selectedDesa = null;

    public $searchGenerus = '';

    public $kelompokGenerus = '';

    public $genderGenerus = '';

    public $jenjangUsia = '';

    public $token;

    public $kegiatan;

    public $tanggalPresensi;

    public $presensiMap = [];

    public $listKelompok = [];

    public $listDesa = [];

    public function mount($token)
    {
        $this->token = $token;

        $this->kegiatan = KegiatanGenerus::with([
            'ms_desa',
            'ms_kelompok',
        ])
            ->where('token', $token)
            ->where('status', 'aktif')
            ->firstOrFail();

        $this->jenjangUsia = $this->kegiatan->jenjang;

        $this->loadDesa();

        $this->loadKelompok();

        $this->tanggalPresensi = today()->format('Y-m-d');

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
        $this->presensiMap = PresensiKegiatanGenerus::query()

            ->where(
                'ms_kegiatan_generus_id', $this->kegiatan->ms_kegiatan_generus_id
            )

            ->whereDate(
                'tanggal_presensi', $this->tanggalPresensi
            )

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
