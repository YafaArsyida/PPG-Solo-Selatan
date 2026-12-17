<?php

namespace App\Http\Livewire\Administrasi\AkunGenerus;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use App\Models\Kelompok;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use AuthorizesDataScope;
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $selectedDesa = '';

    public $selectedKelompok = '';

    public $statusAkun = '';

    public $search = '';

    protected $listeners = [
        'parameterUpdated',
        'AkunGenerusIndex' => '$refresh',
    ];

    public function mount(): void
    {
        $this->authorizeManagement();
        $this->selectedDesa = $this->accessibleDesaQuery()
            ->orderBy('nama_desa')
            ->value('ms_desa_id') ?? '';
    }

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && in_array($user->peran, ['SUPERADMIN', 'ADMIN'], true), 403);
    }

    public function updating($property): void
    {
        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    public function parameterUpdated($desaId): void
    {
        $this->ensureDesaAccessible($desaId);
        $this->selectedDesa = $desaId ?? '';
        $this->selectedKelompok = '';
        $this->resetPage();
    }

    public function updatedSelectedKelompok(): void
    {
        $this->ensureKelompokAccessible($this->selectedKelompok);
    }

    public function resetFilter(): void
    {
        $this->selectedKelompok = '';
        $this->statusAkun = '';
        $this->search = '';
        $this->resetPage();
    }

    protected function baseQuery(): Builder
    {
        return Generus::query()
            ->with(['ms_kelompok.ms_desa', 'pengguna'])
            ->whereIn(
                'ms_kelompok_id',
                Kelompok::accessibleBy(auth()->user())->select('ms_kelompok_id')
            );
    }

    protected function scopedQuery(bool $applySearchAndStatus = true): Builder
    {
        $query = $this->baseQuery();

        if ($this->selectedDesa) {
            $query->whereHas('ms_kelompok', function ($q) {
                $q->where('ms_desa_id', $this->selectedDesa);
            });
        }

        if ($this->selectedKelompok) {
            $query->where('ms_kelompok_id', $this->selectedKelompok);
        }

        if ($applySearchAndStatus) {
            $search = trim((string) $this->search);

            if ($search !== '') {
                $query->where('nama_generus', 'like', '%'.$search.'%');
            }

            if ($this->statusAkun === 'sudah') {
                $query->whereHas('pengguna');
            } elseif ($this->statusAkun === 'belum') {
                $query->whereDoesntHave('pengguna');
            } elseif ($this->statusAkun === 'nonaktif') {
                $query->whereHas('pengguna', function ($q) {
                    $q->where('is_active', false);
                });
            }
        }

        return $query;
    }

    public function getStatistikProperty(): array
    {
        $base = $this->scopedQuery(false);

        return [
            'total' => (clone $base)->count(),
            'sudah' => (clone $base)->whereHas('pengguna')->count(),
            'belum' => (clone $base)->whereDoesntHave('pengguna')->count(),
            'nonaktif' => (clone $base)->whereHas('pengguna', function ($q) {
                $q->where('is_active', false);
            })->count(),
        ];
    }

    public function getKelompokOptionsProperty()
    {
        $query = Kelompok::accessibleBy(auth()->user())
            ->orderBy('nama_kelompok');

        if ($this->selectedDesa) {
            $query->where('ms_desa_id', $this->selectedDesa);
        }

        return $query->get();
    }

    public function render()
    {
        $this->authorizeManagement();
        $this->ensureDesaAccessible($this->selectedDesa);
        $this->ensureKelompokAccessible($this->selectedKelompok);

        $listGenerus = $this->scopedQuery()
            ->orderBy('nama_generus')
            ->orderBy('ms_generus_id')
            ->paginate(25);

        return view('livewire.administrasi.akun-generus.index', [
            'listGenerus' => $listGenerus,
            'statistik' => $this->statistik,
            'kelompokOptions' => $this->kelompokOptions,
        ]);
    }
}
