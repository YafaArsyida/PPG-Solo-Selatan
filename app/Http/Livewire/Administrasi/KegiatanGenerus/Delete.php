<?php

namespace App\Http\Livewire\Administrasi\KegiatanGenerus;

use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\KegiatanGenerus;
use App\Models\PresensiKegiatanGenerus;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Delete extends Component
{
    use AuthorizesDataScope;

    public $kegiatanId = null;

    protected $listeners = [
        'KegiatanDelete'
    ];

    public function KegiatanDelete($kegiatanId)
    {
        $this->ensureKegiatanManageable($kegiatanId);

        $this->kegiatanId = $kegiatanId;
    }

    public function deleteKegiatan()
    {
        if (!$this->kegiatanId) return;

        $this->ensureKegiatanManageable($this->kegiatanId);

        $kegiatan = KegiatanGenerus::find($this->kegiatanId);

        if (!$kegiatan) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Data kegiatan tidak ditemukan'
            ]);

            return;
        }

        // Cek apakah kegiatan sudah memiliki data presensi
        $adaPresensi = PresensiKegiatanGenerus::where(
            'ms_kegiatan_generus_id',
            $this->kegiatanId
        )->exists();

        if ($adaPresensi) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Kegiatan tidak dapat dihapus karena sudah memiliki data presensi.'
            ]);

            return;
        }

        DB::beginTransaction();
        try {
            $kegiatan->delete(); // support soft delete jika pakai SoftDeletes
            DB::commit();

            // Tutup modal
            $this->dispatchBrowserEvent('hide-modal', [
                'modalId' => 'ModalDeleteKegiatan'
            ]);

            // Refresh index
            $this->emit('KegiatanIndex');

            $this->dispatchBrowserEvent('alertify-success', [
                'message' => 'Kegiatan berhasil dihapus!'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function render()
    {
        return view('livewire.administrasi.kegiatan-generus.delete');
    }
}
