<?php

namespace App\Http\Livewire\Dashboard;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Kelompok;
use Livewire\Component;

class TotalKelompok extends Component
{
    use AuthorizesDataScope;

    public $selectedDesa = null;
    public $totalKelompok = 0;

    protected $listeners = [
        'parameterUpdated',
        'KelompokIndex' => '$refresh',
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
            $this->totalKelompok = 0;
            return;
        }

        $this->ensureDesaAccessible($this->selectedDesa);

        $this->totalKelompok = $this->accessibleKelompokQuery()
            ->where('ms_desa_id', $this->selectedDesa)
            ->count();
    }

    public function render()
    {
        return view('livewire.dashboard.total-kelompok');
    }
}
