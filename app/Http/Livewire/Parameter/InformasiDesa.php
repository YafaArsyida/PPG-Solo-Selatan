<?php

namespace App\Http\Livewire\Parameter;

use App\Models\Desa;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class InformasiDesa extends Component
{
    public $heading = 'Informasi Desa';

    public $selectedDesa = null;

    protected $listeners = [
        'parameterUpdated' => 'updateParameter',
    ];

    private function getDesaQuery()
    {
        return Desa::accessibleBy(Auth::user());
    }

    public function mount($heading = 'Informasi Desa')
    {
        $this->heading = $heading;

        $this->selectedDesa = $this->getDesaQuery()
            ->orderBy('nama_desa')
            ->value('ms_desa_id');
    }

    public function updateParameter($desaId = null)
    {
        if ($desaId !== null) {
            abort_unless(
                $this->getDesaQuery()
                    ->where('ms_desa_id', $desaId)
                    ->exists(),
                403
            );
        }

        $this->selectedDesa = $desaId;
    }

    public function render()
    {
        $desa = null;

        if ($this->selectedDesa !== null) {
            $desa = $this->getDesaQuery()
                ->where('ms_desa_id', $this->selectedDesa)
                ->first();
        }
        return view('livewire.parameter.informasi-desa',[
            'desa' => $desa,
        ]);
    }
}
