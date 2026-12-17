<?php

namespace App\Http\Livewire\GenerusPortal;

use App\Http\Livewire\Concerns\AuthorizesGenerusPortal;
use App\Models\PresensiKegiatanGenerus;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class Riwayat extends Component
{
    use AuthorizesGenerusPortal;
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $bulan = '';

    public $status = '';

    public function updating($property): void
    {
        if (in_array($property, ['bulan', 'status'], true)) {
            $this->resetPage();
        }
    }

    public function updatedBulan(): void
    {
        if ($this->bulan !== '' && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->bulan)) {
            $this->bulan = '';
        }
    }

    public function resetFilter(): void
    {
        $this->bulan = '';
        $this->status = '';
        $this->resetPage();
    }

    public function render()
    {
        $generus = $this->portalGenerus();

        $query = PresensiKegiatanGenerus::query()
            ->with([
                'ms_kegiatan_generus.ms_kelompok',
                'ms_kegiatan_generus.ms_desa',
                'ms_kegiatan_generus.ms_daerah',
            ])
            ->where('ms_generus_id', $generus->ms_generus_id);

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $this->bulan)) {
            $awalBulan = Carbon::createFromFormat('Y-m-d', $this->bulan.'-01')
                ->startOfMonth()
                ->toDateString();
            $akhirBulan = Carbon::createFromFormat('Y-m-d', $this->bulan.'-01')
                ->endOfMonth()
                ->toDateString();

            $query->whereBetween('tanggal_presensi', [$awalBulan, $akhirBulan]);
        }

        if (in_array($this->status, ['hadir', 'izin', 'alpha'], true)) {
            $query->where('status_hadir', $this->status);
        }

        $listPresensi = $query
            ->orderByDesc('tanggal_presensi')
            ->orderByDesc('waktu_hadir')
            ->orderByDesc('presensi_kegiatan_generus_id')
            ->paginate(10);

        return view('livewire.generus-portal.riwayat', [
            'listPresensi' => $listPresensi,
        ]);
    }
}
