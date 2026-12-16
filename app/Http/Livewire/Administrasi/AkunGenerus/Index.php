<?php

namespace App\Http\Livewire\Administrasi\AkunGenerus;

use App\Exports\KredensialGenerusExport;
use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\Kelompok;
use App\Services\GenerusAccountService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use AuthorizesDataScope;
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $selectedDesa = '';

    public $selectedKelompok = '';

    public $statusAkun = '';

    public $search = '';

    public $credentials = [];

    public $credentialLabel = '';

    public $resetTargetId = null;

    public $resetTargetName = '';

    public $infoAkun = [];

    protected $listeners = [
        'AkunGenerusIndex' => '$refresh',
    ];

    public function mount(): void
    {
        $this->authorizeManagement();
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

    public function updatedSelectedDesa(): void
    {
        $this->ensureDesaAccessible($this->selectedDesa);
        $this->selectedKelompok = '';
    }

    public function updatedSelectedKelompok(): void
    {
        $this->ensureKelompokAccessible($this->selectedKelompok);
    }

    public function resetFilter(): void
    {
        $this->selectedDesa = '';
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

    public function getDesaOptionsProperty()
    {
        return Desa::accessibleBy(auth()->user())
            ->orderBy('nama_desa')
            ->get();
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

    public function generateAllMissing(): void
    {
        $this->authorizeManagement();

        $ids = $this->baseQuery()
            ->whereDoesntHave('pengguna')
            ->pluck('ms_generus_id')
            ->all();

        $this->runGenerate($ids, 'Generate Semua Akun');
    }

    public function generateFiltered(): void
    {
        $this->authorizeManagement();

        if (! $this->selectedDesa && ! $this->selectedKelompok) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Pilih desa atau kelompok terlebih dahulu.',
            ]);

            return;
        }

        $this->ensureDesaAccessible($this->selectedDesa);
        $this->ensureKelompokAccessible($this->selectedKelompok);

        $ids = $this->scopedQuery(false)
            ->whereDoesntHave('pengguna')
            ->pluck('ms_generus_id')
            ->all();

        $this->runGenerate($ids, 'Generate Akun sesuai Filter');
    }

    public function generateForGenerus($generusId): void
    {
        $this->authorizeManagement();
        $this->ensureGenerusAccessible($generusId);

        $this->runGenerate([(int) $generusId], 'Generate Akun');
    }

    protected function runGenerate(array $generusIds, string $label): void
    {
        try {
            $credentials = app(GenerusAccountService::class)
                ->generateForGenerusIds($generusIds);

            if (empty($credentials)) {
                $this->dispatchBrowserEvent('alertify-error', [
                    'message' => 'Tidak ada Generus yang perlu dibuatkan akun.',
                ]);

                return;
            }

            $this->credentials = $credentials;
            $this->credentialLabel = $label.' ('.count($credentials).' akun)';

            $this->dispatchBrowserEvent('alertify-success', [
                'message' => count($credentials).' akun Generus berhasil dibuat.',
            ]);
            $this->dispatchBrowserEvent('show-modal', [
                'modalId' => 'ModalKredensialGenerus',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal membuat akun generus', ['exception' => get_class($e)]);

            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Gagal membuat akun Generus. Silakan coba lagi.',
            ]);
        }
    }

    public function prepareResetPassword($generusId): void
    {
        $this->authorizeManagement();
        $this->ensureGenerusAccessible($generusId);

        $generus = Generus::with('pengguna')->findOrFail($generusId);

        if (! $generus->pengguna) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Generus ini belum memiliki akun.',
            ]);

            return;
        }

        $this->resetTargetId = $generus->ms_generus_id;
        $this->resetTargetName = $generus->nama_generus;

        $this->dispatchBrowserEvent('show-modal', [
            'modalId' => 'ModalKonfirmasiResetAkunGenerus',
        ]);
    }

    public function cancelResetPassword(): void
    {
        $this->resetTargetId = null;
        $this->resetTargetName = '';
    }

    public function confirmResetPassword(): void
    {
        $this->authorizeManagement();

        if (! $this->resetTargetId) {
            return;
        }

        $this->ensureGenerusAccessible($this->resetTargetId);

        try {
            $credential = app(GenerusAccountService::class)
                ->resetPasswordForGenerus((int) $this->resetTargetId);

            if (! $credential) {
                $this->dispatchBrowserEvent('alertify-error', [
                    'message' => 'Akun Generus tidak ditemukan.',
                ]);

                return;
            }

            $this->resetTargetId = null;
            $this->resetTargetName = '';
            $this->credentials = [$credential];
            $this->credentialLabel = 'Reset Password';

            $this->dispatchBrowserEvent('hide-modal', [
                'modalId' => 'ModalKonfirmasiResetAkunGenerus',
            ]);
            $this->dispatchBrowserEvent('alertify-success', [
                'message' => 'Password akun Generus berhasil direset.',
            ]);
            $this->dispatchBrowserEvent('show-modal', [
                'modalId' => 'ModalKredensialGenerus',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal reset password generus', ['exception' => get_class($e)]);

            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Gagal reset password. Silakan coba lagi.',
            ]);
        }
    }

    public function showAccountInfo($generusId): void
    {
        $this->authorizeManagement();
        $this->ensureGenerusAccessible($generusId);

        $generus = Generus::with(['pengguna', 'ms_kelompok.ms_desa'])
            ->findOrFail($generusId);

        if (! $generus->pengguna) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Generus ini belum memiliki akun.',
            ]);

            return;
        }

        $account = $generus->pengguna;

        $this->infoAkun = [
            'nama_generus' => $generus->nama_generus,
            'kelompok' => optional($generus->ms_kelompok)->nama_kelompok ?? '-',
            'desa' => optional(optional($generus->ms_kelompok)->ms_desa)->nama_desa ?? '-',
            'username' => $account->username ?? '-',
            'peran' => $account->peran ?? '-',
            'status_akun' => $account->is_active ? 'Aktif' : 'Nonaktif',
            'dibuat_pada' => optional($account->created_at)->format('d-m-Y H:i') ?? '-',
        ];

        $this->dispatchBrowserEvent('show-modal', [
            'modalId' => 'ModalInfoAkunGenerus',
        ]);
    }

    public function closeCredentials(): void
    {
        $this->credentials = [];
        $this->credentialLabel = '';
    }

    public function exportCredentials()
    {
        $this->authorizeManagement();

        if (empty($this->credentials)) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Tidak ada kredensial untuk diekspor.',
            ]);

            return null;
        }

        $fileName = 'kredensial-generus-'.now()->format('Ymd-His').'.xlsx';

        return Excel::download(
            new KredensialGenerusExport($this->credentials),
            $fileName
        );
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
            'desaOptions' => $this->desaOptions,
            'kelompokOptions' => $this->kelompokOptions,
        ]);
    }
}
