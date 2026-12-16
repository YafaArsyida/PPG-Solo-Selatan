<?php

namespace App\Http\Livewire\GenerusPortal;

use App\Http\Livewire\Concerns\AuthorizesGenerusPortal;
use Livewire\Component;

class Profil extends Component
{
    use AuthorizesGenerusPortal;

    public function render()
    {
        return view('livewire.generus-portal.profil', [
            'generus' => $this->portalGenerus(),
            'user' => auth()->user(),
        ]);
    }
}
