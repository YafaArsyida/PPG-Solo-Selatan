<?php

namespace App\Http\Livewire\LaporanKegiatan\KegiatanEvent;

use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;
use Livewire\Component;
use Livewire\WithPagination;

class Attendance extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $ms_kegiatan_generus_id;
    public $ms_desa_id;
    public $scope;

    public $search = '';
    public $gender = '';

    public $ms_kelompok_id = null;

    public $listKelompok = [];

    protected $listeners = [
        'setKegiatan' => 'setKegiatan',
    ];

    public function mount($kegiatanId = null)
    {
        $this->ms_kegiatan_generus_id = $kegiatanId;
    }

    public function setKegiatan($kegiatanId, $desaId, $scope)
    {
        $this->ms_kegiatan_generus_id = $kegiatanId;
        $this->ms_desa_id = $desaId;
        $this->scope = $scope;
        $this->ms_kelompok_id = null;

        // LIST KELOMPOK BERDASARKAN SCOPE
        if ($scope === 'daerah') {

            // Scope daerah → semua kelompok
            $this->listKelompok = Kelompok::orderBy('nama_kelompok')
                ->get();

        } elseif ($scope === 'desa') {

            // Scope desa → semua kelompok dalam desa
            $this->listKelompok = Kelompok::where(
                    'ms_desa_id',
                    $desaId
                )
                ->orderBy('nama_kelompok')
                ->get();

        } elseif ($scope === 'kelompok') {

            // Scope kelompok → hanya kelompok target kegiatan
            $kegiatan = KegiatanGenerus::find($kegiatanId);

            $this->listKelompok = Kelompok::where(
                    'ms_kelompok_id',
                    $kegiatan->ms_kelompok_id
                )
                ->orderBy('nama_kelompok')
                ->get();

        } else {

            // Fallback → kelompok dalam desa
            $this->listKelompok = Kelompok::where(
                    'ms_desa_id',
                    $desaId
                )
                ->orderBy('nama_kelompok')
                ->get();
        }

        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingMsKelompokId()
    {
        $this->resetPage();
    }

    public function updatingGender()
    {
        $this->resetPage();
    }

    public function getPresensiProperty()
    {
        $kegiatan = KegiatanGenerus::find($this->ms_kegiatan_generus_id);

        if (!$kegiatan) {
            return Generus::whereRaw('1 = 0')->paginate(50);
        }

        return $kegiatan->kehadiranPesertaQuery()
            ->with([
                'ms_kelompok.ms_desa',
                'presensi_kegiatan_generus' => function ($q) {
                    $q->where('ms_kegiatan_generus_id', $this->ms_kegiatan_generus_id)
                        ->orderByDesc('waktu_hadir');
                },
            ])
            ->when($this->search, function ($q) {
                $q->where('nama_generus', 'like', '%' . $this->search . '%');
            })

            ->when($this->gender, function ($q) {
                $q->where('jenis_kelamin', $this->gender);
            })

            ->when($this->ms_kelompok_id, function ($q) {
                $q->where('ms_kelompok_id', $this->ms_kelompok_id);
            })

            ->orderByRaw(
                "CASE COALESCE((
                    SELECT status_hadir
                    FROM presensi_kegiatan_generus
                    WHERE presensi_kegiatan_generus.ms_generus_id = ms_generus.ms_generus_id
                        AND presensi_kegiatan_generus.ms_kegiatan_generus_id = ?
                    ORDER BY presensi_kegiatan_generus.waktu_hadir DESC,
                        presensi_kegiatan_generus.presensi_kegiatan_generus_id DESC
                    LIMIT 1
                ), 'alfa')
                    WHEN 'hadir' THEN 1
                    WHEN 'izin' THEN 2
                    WHEN 'sakit' THEN 3
                    WHEN 'alfa' THEN 4
                    ELSE 3
                END",
                [$this->ms_kegiatan_generus_id]
            )
            ->orderBy('nama_generus')
            ->paginate(50);
    }

    public function render()
    {
        return view('livewire.laporan-kegiatan.kegiatan-event.attendance',[
            'presensi' => $this->presensi,
            'listKelompok' => $this->listKelompok,
        ]);
    }
}
