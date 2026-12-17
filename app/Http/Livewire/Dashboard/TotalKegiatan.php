<?php

namespace App\Http\Livewire\Dashboard;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\KegiatanGenerus;
use Livewire\Component;

class TotalKegiatan extends Component
{
    use AuthorizesDataScope;

    public $selectedDesa = null;
    public $totalKegiatan = 0;

    protected $listeners = [
        'parameterUpdated',
        'KegiatanIndex' => '$refresh',
    ];

    public function mount()
    {
        $this->loadData();
    }

    public function parameterUpdated($desaId)
    {
        $this->ensureDesaAccessible($desaId);

        $this->selectedDesa = $desaId;
        $this->loadData();
    }

    public function loadData()
    {
        // Guard clause
        if (!$this->selectedDesa) {
            $this->totalKegiatan = 0;
            return;
        }

        $this->ensureDesaAccessible($this->selectedDesa);

        $query = KegiatanGenerus::query();
        $this->applyAccessibleKegiatanVisibility($query, $this->selectedDesa);

        $this->totalKegiatan = $query->count();
    }
    public function render()
    {
        return view('livewire.dashboard.total-kegiatan');
    }
}
