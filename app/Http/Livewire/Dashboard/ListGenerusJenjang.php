<?php

namespace App\Http\Livewire\Dashboard;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class ListGenerusJenjang extends Component
{
    use AuthorizesDataScope;
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $selectedDesa = null;
    public $jenjangUsia = null;
    public $search = null;

    protected $listeners = [
        'parameterUpdated' => 'setDesa'
    ];

    public function setDesa($desaId)
    {
        $this->ensureDesaAccessible($desaId);

        $this->selectedDesa = $desaId;
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingJenjangUsia()
    {
        $this->resetPage();
    }

    public function getGenerusProperty()
    {
        // Guard clause
        if (!$this->selectedDesa) {
            return Generus::query()->whereRaw('1 = 0');
        }

        $this->ensureDesaAccessible($this->selectedDesa);

        $kelompokIds = $this->accessibleKelompokIds($this->selectedDesa);

        if (empty($kelompokIds)) {
            return Generus::query()->whereRaw('1 = 0');
        }

        $query = Generus::with('ms_kelompok.ms_desa')
            ->whereIn('ms_kelompok_id', $kelompokIds);

        // Search
        if ($this->search) {
            $query->where('nama_generus', 'like', "%{$this->search}%");
        }

        // Filter Jenjang Usia
        if ($this->jenjangUsia) {
            [$min, $max] = Generus::jenjangUsiaMap()[$this->jenjangUsia];

            $startDate = now()->subYears($max)->startOfDay();
            $endDate   = now()->subYears($min)->endOfDay();

            $query->whereBetween('tanggal_lahir', [$startDate, $endDate]);
        }

        return $query->orderBy('nama_generus');
    }

    public function render()
    {
        return view('livewire.dashboard.list-generus-jenjang',[
            'data' => $this->generus->paginate(20)
        ]);
    }
}
