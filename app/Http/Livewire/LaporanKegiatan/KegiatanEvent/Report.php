<?php

namespace App\Http\Livewire\LaporanKegiatan\KegiatanEvent;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Desa;
use App\Models\KegiatanGenerus;
use App\Services\Reports\LaporanKegiatanEventReportService;
use Livewire\Component;

class Report extends Component
{
    use AuthorizesDataScope;
    public $kegiatan;
    public $kegiatanId;
    public $ms_desa_id;
    public $nama_desa = '-';
    public $totalInfaq = 0;

    public $laporanRows = [];

    public $grandTotal = [
        'target_l' => 0,
        'target_p' => 0,
        'target_total' => 0,

        'hadir_l' => 0,
        'hadir_p' => 0,
        'hadir_total' => 0,

        'alfa' => 0,
    ];

    protected $listeners = [
        'ReportEvent' => 'loadReport'
    ];

    public function loadReport($kegiatanId, $desaId)
    {
        $this->ensureKegiatanAccessible($kegiatanId);
        $this->ensureDesaAccessible($desaId);

        $this->resetReport();
        $this->kegiatanId = $kegiatanId;
        $this->ms_desa_id = $desaId;

        // DESA
        $desa = Desa::find($desaId);
        $this->nama_desa = $desa?->nama_desa ?? '-';

        // KEGIATAN
        $this->kegiatan = KegiatanGenerus::with([
            'ms_desa',
            'ms_kelompok'
        ])->find($kegiatanId);

        if (!$this->kegiatan) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Data kegiatan tidak ditemukan'
            ]);

            return;
        }

        // Ambil scope dari kegiatan
        $scope = $this->kegiatan->scope;

        // GENERATE REPORT
        $this->generateTableReport();

        // CHILD COMPONENT
        $this->emitTo(
            'laporan-kegiatan.kegiatan-event.attendance',
            'setKegiatan',
            $kegiatanId,
            $desaId,
            $scope
        );

        // SUCCESS
        $this->dispatchBrowserEvent('alertify-success', [
            'message' => 'Laporan kegiatan berhasil dimuat'
        ]);
    }

    // GENERATE TABLE REPORT
    private function generateTableReport()
    {
        if (!$this->kegiatan) {
            return;
        }

        $data = app(LaporanKegiatanEventReportService::class)
            ->getData((int) $this->kegiatanId, $this->accessibleKelompokIds());

        $this->laporanRows = $data['rows'];
        $this->grandTotal = $data['grandTotal'];
        $this->totalInfaq = $data['totalInfaq'];
    }

    // RESET REPORT
    private function resetReport()
    {
        $this->laporanRows = [];

        $this->totalInfaq = 0;

        $this->grandTotal = [
            'target_l' => 0,
            'target_p' => 0,
            'target_total' => 0,

            'hadir_l' => 0,
            'hadir_p' => 0,
            'hadir_total' => 0,

            'alfa' => 0,
        ];
    }

    // COMPUTED
    public function getPersentaseGlobalProperty()
    {
        if ($this->grandTotal['target_total'] == 0) {
            return 0;
        }

        return round(
            (
                $this->grandTotal['hadir_total']
                /
                $this->grandTotal['target_total']
            ) * 100
        );
    }
    
    public function render()
    {
        return view('livewire.laporan-kegiatan.kegiatan-event.report');
    }
}
