<?php

namespace App\Http\Livewire\Administrasi\AkunGenerus;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\Generus;
use Livewire\Component;

class Detail extends Component
{
    use AuthorizesDataScope;

    public $infoAkun = [];

    protected $listeners = [
        'showAccountInfo',
    ];

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && in_array($user->peran, ['SUPERADMIN', 'ADMIN'], true), 403);
    }

    public function showAccountInfo($generusId): void
    {
        $this->authorizeManagement();
        $this->ensureGenerusAccessible($generusId);
        $this->infoAkun = [];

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
    }

    public function render()
    {
        $this->authorizeManagement();

        return view('livewire.administrasi.akun-generus.detail');
    }
}
