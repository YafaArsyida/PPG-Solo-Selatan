<?php

namespace App\Http\Livewire\LaporanKegiatan\KegiatanEvent;

use App\Models\Desa;
use App\Models\KegiatanGenerus;
use App\Services\Reports\LaporanKegiatanGlobalReportService;
use Carbon\Carbon;
use Livewire\Component;

class GlobalReport extends Component
{
    public $kegiatan;
    public $kegiatanId;
    public $ms_desa_id;
    public $nama_desa = '-';

    public $startDate;
    public $endDate;

    public $laporanRows = [];

    public $grandTotal = [
        'jumlah' => 0,
        'hadir' => 0,
        'izin' => 0,
        'alfa' => 0,
        'p_hadir' => 0,
        'p_izin' => 0,
        'p_alfa' => 0,
    ];

    protected $listeners = [
        'ReportEventGlobal' => 'loadReport',
    ];

    public function loadReport($kegiatanId, $desaId = null)
    {
        $this->resetReport();

        $this->kegiatanId = $kegiatanId;
        $this->ms_desa_id = $desaId;

        // DESA
        $desa = Desa::find($desaId);
        $this->nama_desa = $desa?->nama_desa ?? '-';

        // KEGIATAN
        $this->kegiatan = KegiatanGenerus::with([
            'ms_desa',
            'ms_kelompok',
        ])->find($kegiatanId);

        if (!$this->kegiatan) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Data kegiatan tidak ditemukan',
            ]);

            return;
        }

        // Periode default mengikuti tanggal kegiatan (event = sekali).
        $tanggal = $this->kegiatan->tanggal
            ? Carbon::parse($this->kegiatan->tanggal)->format('Y-m-d')
            : now()->format('Y-m-d');

        $this->startDate = $tanggal;
        $this->endDate = $tanggal;

        $this->generateTableReport();

        $this->dispatchBrowserEvent('alertify-success', [
            'message' => 'Rekap global kegiatan berhasil dimuat',
        ]);
    }

    public function updatedStartDate()
    {
        $this->generateTableReport();

        $this->dispatchBrowserEvent('alertify-success', [
            'message' => 'Periode diperbarui',
        ]);
    }

    public function updatedEndDate()
    {
        $this->generateTableReport();

        $this->dispatchBrowserEvent('alertify-success', [
            'message' => 'Periode diperbarui',
        ]);
    }

    public function resetTanggal()
    {
        $tanggal = $this->kegiatan?->tanggal
            ? Carbon::parse($this->kegiatan->tanggal)->format('Y-m-d')
            : now()->format('Y-m-d');

        $this->startDate = $tanggal;
        $this->endDate = $tanggal;

        $this->generateTableReport();

        $this->dispatchBrowserEvent('alertify-success', [
            'message' => 'Periode diperbarui',
        ]);
    }

    private function resetReport()
    {
        $this->laporanRows = [];

        $this->grandTotal = [
            'jumlah' => 0,
            'hadir' => 0,
            'izin' => 0,
            'alfa' => 0,
            'p_hadir' => 0,
            'p_izin' => 0,
            'p_alfa' => 0,
        ];
    }

    private function generateTableReport()
    {
        $data = app(LaporanKegiatanGlobalReportService::class)
            ->getData(
                (int) $this->kegiatanId,
                $this->startDate,
                $this->endDate
            );

        $this->laporanRows = $data['rows'];
        $this->grandTotal = $data['grandTotal'];
    }

    public function render()
    {
        return view('livewire.laporan-kegiatan.kegiatan-event.global-report');
    }
}
