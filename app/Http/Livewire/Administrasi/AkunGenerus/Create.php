<?php

namespace App\Http\Livewire\Administrasi\AkunGenerus;

use App\Exports\KredensialGenerusExport;
use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use App\Models\Kelompok;
use App\Services\GenerusAccountService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Create extends Component
{
    use AuthorizesDataScope;

    public $selectedDesa = '';

    public $selectedKelompok = '';

    public $credentials = [];

    public $credentialLabel = '';

    protected $listeners = [
        'parameterUpdated',
        'generateAllMissing',
        'generateFiltered',
        'generateForGenerus',
    ];

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && in_array($user->peran, ['SUPERADMIN', 'ADMIN'], true), 403);
    }

    public function parameterUpdated($desaId): void
    {
        $this->ensureDesaAccessible($desaId);
        $this->selectedDesa = $desaId ?? '';
    }

    protected function baseQuery(): Builder
    {
        return Generus::query()
            ->whereIn(
                'ms_kelompok_id',
                Kelompok::accessibleBy(auth()->user())->select('ms_kelompok_id')
            );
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

    public function generateFiltered($desaId = null, $kelompokId = null): void
    {
        $this->authorizeManagement();

        $desaId = $desaId ?? $this->selectedDesa;
        $kelompokId = $kelompokId ?? $this->selectedKelompok;

        if (! $desaId && ! $kelompokId) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Pilih desa atau kelompok terlebih dahulu.',
            ]);

            return;
        }

        $this->ensureDesaAccessible($desaId);
        $this->ensureKelompokAccessible($kelompokId);

        $query = $this->baseQuery();

        if ($desaId) {
            $query->whereHas('ms_kelompok', function ($q) use ($desaId) {
                $q->where('ms_desa_id', $desaId);
            });
        }

        if ($kelompokId) {
            $query->where('ms_kelompok_id', $kelompokId);
        }

        $ids = $query->whereDoesntHave('pengguna')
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
            $this->emit('AkunGenerusIndex');
            $this->dispatchBrowserEvent('alertify-success', [
                'message' => count($credentials).' akun Generus berhasil dibuat.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal membuat akun generus', ['exception' => get_class($e)]);

            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Gagal membuat akun Generus. Silakan coba lagi.',
            ]);
        }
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

        return Excel::download(
            new KredensialGenerusExport($this->credentials),
            'kredensial-generus-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function render()
    {
        $this->authorizeManagement();
        $this->ensureDesaAccessible($this->selectedDesa);

        return view('livewire.administrasi.akun-generus.create');
    }
}
