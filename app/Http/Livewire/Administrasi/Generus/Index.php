<?php

namespace App\Http\Livewire\Administrasi\Generus;

use App\Exports\ExportGenerus;
use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use App\Models\Kelompok;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use AuthorizesDataScope;
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $namaDesa = '';
    public $selectedDesa = null;
    
    public $search = '';
    public $gender = '';
    public $status_generus = 'sambung';
    public $jenjangUsia = '';

    public $activeTab = 'semua';
    
    protected $listeners = [
        'parameterUpdated',
        'GenerusIndex' => '$refresh',
    ];

    public function setActiveTab($tab)
    {
        $this->resetPage();
        $this->activeTab = $tab;
    }

    public function updating($property)
    {
        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    public function resetFilter()
    {
        $this->search = '';
        $this->gender = '';
        $this->status_generus = 'sambung';
        $this->jenjangUsia = '';
        $this->activeTab = 'semua';
        $this->resetPage();
    }

    /**
     * Terima parameter dari @livewire('parameter.desa')
     */
    public function parameterUpdated($desaId)
    {
        $this->ensureDesaAccessible($desaId);

        $this->selectedDesa = $desaId;
        $this->activeTab = 'semua';
    }

    public function updatedSelectedDesa()
    {
        $this->ensureDesaAccessible($this->selectedDesa);
    }

    public function getKelompokProperty()
    {
        if (!$this->selectedDesa) {
            return collect();
        }

        $this->ensureDesaAccessible($this->selectedDesa);

        return Kelompok::accessibleBy(auth()->user())
            ->where('ms_desa_id', $this->selectedDesa)
            ->orderBy('nama_kelompok')
            ->get();
    }

    public function getAllGenerusProperty()
    {
        return $this->generusQuery();
    }

    private function generusQuery()
    {
        // Guard clause
        if (!$this->selectedDesa) {
            return Generus::query()->whereRaw('1 = 0');
        }

        $this->ensureDesaAccessible($this->selectedDesa);

        $accessibleKelompokIds = $this->accessibleKelompokIds($this->selectedDesa);

        if (empty($accessibleKelompokIds)) {
            return Generus::query()->whereRaw('1 = 0');
        }

        $query = Generus::with('ms_kelompok.ms_desa')
            ->whereIn('ms_kelompok_id', $accessibleKelompokIds);


        // Search
        $search = trim((string) $this->search);

        if ($search !== '') {
            $query->where('nama_generus', 'like', '%' . $search . '%');
        }

        // Status
        if ($this->status_generus) {
            $query->where('status_generus', $this->status_generus);
        }

        // Gender
        if ($this->gender) {
            $query->where('jenis_kelamin', $this->gender);
        }

        // Jenjang usia
        if ($this->jenjangUsia) {

            $range = Generus::jenjangUsiaMap()[$this->jenjangUsia] ?? null;

            if ($range) {

                [$min, $max] = $range;

                $startDate = now()->subYears($max)->startOfDay();
                $endDate   = now()->subYears($min)->endOfDay();

                $query->whereBetween('tanggal_lahir', [$startDate, $endDate]);
            }
        }

        // Filter tab kelompok
        if (str_contains($this->activeTab, 'kelompok-')) {
            $kelompokId = str_replace('kelompok-', '', $this->activeTab);
            $this->ensureKelompokAccessible($kelompokId);

            $query->where('ms_kelompok_id', $kelompokId);
        }

        return $query;
    }

    public function exportExcel()
    {
        return Excel::download(
            new ExportGenerus($this->generusQuery()),
            'Data-Generus.xlsx'
        );
    }

    public function render()
    {
        return view('livewire.administrasi.generus.index', [
            'kelompok'   => $this->kelompok,
            'allGenerus' => $this->allGenerus->paginate(50),
        ]);
    }
}
