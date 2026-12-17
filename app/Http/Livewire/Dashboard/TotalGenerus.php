<?php

namespace App\Http\Livewire\Dashboard;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use Livewire\Component;

class TotalGenerus extends Component
{
    use AuthorizesDataScope;

    public $selectedDesa = null;
    public $totalGenerus = 0;

    protected $listeners = [
        'parameterUpdated',
        'GenerusIndex' => '$refresh',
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
            $this->totalGenerus = 0;
            return;
        }

        $this->ensureDesaAccessible($this->selectedDesa);

        $kelompokIds = $this->accessibleKelompokIds($this->selectedDesa);

        if (empty($kelompokIds)) {
            $this->totalGenerus = 0;
            return;
        }

        $this->totalGenerus = Generus::query()
            ->whereIn('ms_kelompok_id', $kelompokIds)
            ->count();
    }

    public function render()
    {
        return view('livewire.dashboard.total-generus');
    }
}
