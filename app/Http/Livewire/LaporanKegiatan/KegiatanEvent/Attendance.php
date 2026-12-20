<?php

namespace App\Http\Livewire\LaporanKegiatan\KegiatanEvent;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\Kelompok;
use App\Services\Reports\LaporanKegiatanEventAttendanceService;
use Livewire\Component;
use Livewire\WithPagination;

class Attendance extends Component
{
    use AuthorizesDataScope;
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $ms_kegiatan_generus_id;
    public $ms_desa_id;
    public $scope;

    public $search = '';
    public $gender = '';
    public $status = '';

    public $ms_kelompok_id = null;

    public $listKelompok = [];

    private $kegiatanModel = null;

    protected $listeners = [
        'setKegiatan' => 'setKegiatan',
    ];

    public function mount($kegiatanId = null)
    {
        $this->ms_kegiatan_generus_id = $kegiatanId;
    }

    public function setKegiatan($kegiatanId, $desaId, $scope)
    {
        $this->ensureKegiatanAccessible($kegiatanId);
        $this->ensureDesaAccessible($desaId);

        $this->ms_kegiatan_generus_id = $kegiatanId;
        $this->ms_desa_id = $desaId;
        $this->scope = $scope;
        $this->ms_kelompok_id = null;
        $this->status = '';

        $kelompokQuery = $this->accessibleKelompokQuery();

        if ($scope === 'desa') {
            $kelompokQuery->where('ms_desa_id', $desaId);
        } elseif ($scope === 'kelompok') {
            $kegiatan = KegiatanGenerus::find($kegiatanId);
            $kelompokQuery->where('ms_kelompok_id', $kegiatan?->ms_kelompok_id ?? 0);
        } elseif ($scope !== 'daerah') {
            $kelompokQuery->where('ms_desa_id', $desaId);
        }

        $this->listKelompok = $kelompokQuery
            ->orderBy('nama_kelompok')
            ->get();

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

    public function updatingStatus()
    {
        $this->resetPage();
    }

    public function getPresensiProperty()
    {
        $kegiatan = $this->kegiatanModel();

        if (!$kegiatan) {
            return Generus::whereRaw('1 = 0')->paginate(50);
        }

        $service = app(LaporanKegiatanEventAttendanceService::class);

        $query = $this->status === 'alfa'
            ? $service->getAlfaQuery($kegiatan, $this->attendanceFilters())
            : $service->getListQuery($kegiatan, $this->attendanceFilters());

        return $query->paginate(50);
    }

    public function getSummaryProperty()
    {
        $kegiatan = $this->kegiatanModel();

        if (!$kegiatan) {
            return [
                'hadir' => 0,
                'izin' => 0,
                'alfa' => 0,
                'total' => 0,
                'target' => 0,
            ];
        }

        return app(LaporanKegiatanEventAttendanceService::class)
            ->getSummary($kegiatan, $this->attendanceFilters());
    }

    private function kegiatanModel(): ?KegiatanGenerus
    {
        if (!$this->ms_kegiatan_generus_id) {
            return null;
        }

        if (
            $this->kegiatanModel
            && $this->kegiatanModel->getKey() == $this->ms_kegiatan_generus_id
        ) {
            return $this->kegiatanModel;
        }

        $this->kegiatanModel = KegiatanGenerus::find($this->ms_kegiatan_generus_id);

        return $this->kegiatanModel;
    }

    private function attendanceFilters(): array
    {
        $this->ensureKelompokAccessible($this->ms_kelompok_id);

        return [
            'search' => $this->search,
            'gender' => $this->gender,
            'ms_kelompok_id' => $this->ms_kelompok_id,
            'allowed_kelompok_ids' => $this->accessibleKelompokIds(),
        ];
    }

    public function render()
    {
        return view('livewire.laporan-kegiatan.kegiatan-event.attendance', [
            'presensi' => $this->presensi,
            'summary' => $this->summary,
            'listKelompok' => $this->listKelompok,
        ]);
    }
}
