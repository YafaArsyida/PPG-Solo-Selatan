<?php

namespace App\Http\Livewire\Dashboard;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\KegiatanGenerus;
use App\Models\PresensiKegiatanGenerus;
use Livewire\Component;

class RingkasanKegiatanHariIni extends Component
{
    use AuthorizesDataScope;

    public $selectedDesa = null;
    public $selectedKegiatan = null;

    public $listKegiatan = [];

    public $hadir = 0;
    public $izin = 0;
    public $alfa = 0;

    protected $listeners = [
        'parameterUpdated'
    ];

    public function mount()
    {
        $this->loadKegiatan();
    }

    public function parameterUpdated($desaId)
    {
        $this->ensureDesaAccessible($desaId);

        $this->resetSummary();
        $this->selectedDesa = $desaId;
        $this->selectedKegiatan = null;

        $this->loadKegiatan();
    }

    public function updatedSelectedKegiatan()
    {
        $this->loadSummary();
    }

    private function loadKegiatan()
    {
        if (!$this->selectedDesa) {
            $this->listKegiatan = [];
            return;
        }

        $this->ensureDesaAccessible($this->selectedDesa);

        $query = KegiatanGenerus::query();
        $this->applyAccessibleKegiatanVisibility($query, $this->selectedDesa);

        $this->listKegiatan = $query
            ->whereBetween('tanggal', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ])
            ->orderBy('waktu')
            ->get();
    }

    private function loadSummary()
    {
        if (!$this->selectedKegiatan) {
            $this->resetSummary();
            return;
        }

        $this->ensureKegiatanAccessible($this->selectedKegiatan);

        $kegiatan = KegiatanGenerus::find($this->selectedKegiatan);

        abort_unless(
            $kegiatan && (
                $kegiatan->scope === 'daerah'
                || (int) $kegiatan->ms_desa_id === (int) $this->selectedDesa
            ),
            403
        );

        $kelompokIds = $this->accessibleKelompokIds($this->selectedDesa);

        if (empty($kelompokIds)) {
            $this->resetSummary();
            return;
        }

        $query = PresensiKegiatanGenerus::where('ms_kegiatan_generus_id', $this->selectedKegiatan)
            ->whereHas('ms_generus', function ($q) use ($kelompokIds) {
                $q->whereIn('ms_kelompok_id', $kelompokIds);
            });

        $this->hadir = (clone $query)->where('status_hadir', 'hadir')->count();
        $this->izin = (clone $query)->where('status_hadir', 'izin')->count();
    }

    private function resetSummary()
    {
        $this->hadir = 0;
        $this->izin = 0;
        $this->alfa = 0;
    }
    public function render()
    {
        return view('livewire.dashboard.ringkasan-kegiatan-hari-ini');
    }
}
