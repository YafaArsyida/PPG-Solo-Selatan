<?php

namespace App\Http\Livewire\Parameter;

use App\Models\Desa as ModelsDesa;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Desa extends Component
{
    public $selectedDesa = null;

    private function getDesaQuery()
    {
        return ModelsDesa::accessibleBy(Auth::user());
    }

    public function mount()
    {
        $this->selectedDesa = $this->getDesaQuery()
            ->orderBy('nama_desa')
            ->value('ms_desa_id');
    }

    public function updatedSelectedDesa()
    {
        if ($this->selectedDesa !== null) {
            abort_unless(
                $this->getDesaQuery()->where('ms_desa_id', $this->selectedDesa)->exists(),
                403
            );
        }

        $this->checkAndEmitParameters();
    }

    private function checkAndEmitParameters()
    {
        if ($this->selectedDesa !== null) {
            $this->emit('parameterUpdated', $this->selectedDesa);
            $this->dispatchBrowserEvent('alertify-success', ['message' => 'Memperbarui...']);
        }
    }

    public function refreshParameters()
    {
        $this->selectedDesa = null;
        $this->emit('parameterUpdated', null);
    }

    public function render()
    {
        if ($this->selectedDesa !== null) {
            abort_unless(
                $this->getDesaQuery()->where('ms_desa_id', $this->selectedDesa)->exists(),
                403
            );
        }

        return view('livewire.parameter.desa', [
            'select_desa' => $this->getDesaQuery()
                ->orderBy('nama_desa')
                ->get(),
        ]);
    }
}
