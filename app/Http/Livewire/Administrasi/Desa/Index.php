<?php

namespace App\Http\Livewire\Administrasi\Desa;

use App\Models\Desa;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $namaJenjang = '';

    protected $listeners = [
        'DesaIndex' => '$refresh',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function resetFilter()
    {
        $this->search = '';
        $this->resetPage();
    }

    public function render()
    {
        $data = Desa::accessibleBy(auth()->user());
        // filter pencarian
        if ($this->search) {
            $data->where('nama_desa', 'like', '%' . $this->search . '%');
        }

        return view('livewire.administrasi.desa.index',[
            'data' => $data->orderBy('nama_desa')->paginate(10)
        ]);
    }
}
