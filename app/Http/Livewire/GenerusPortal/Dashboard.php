<?php

namespace App\Http\Livewire\GenerusPortal;

use App\Http\Livewire\Concerns\AuthorizesGenerusPortal;
use App\Models\PresensiKegiatanGenerus;
use Livewire\Component;

class Dashboard extends Component
{
    use AuthorizesGenerusPortal;

    public function render()
    {
        $generus = $this->portalGenerus();
        $periode = now();

        $presensiQuery = PresensiKegiatanGenerus::query()
            ->where('ms_generus_id', $generus->ms_generus_id);

        $totalHadir = (clone $presensiQuery)
            ->where('status_hadir', 'hadir')
            ->count();

        $hadirBulanIni = (clone $presensiQuery)
            ->where('status_hadir', 'hadir')
            ->whereBetween('tanggal_presensi', [
                $periode->copy()->startOfMonth()->toDateString(),
                $periode->copy()->endOfMonth()->toDateString(),
            ])
            ->count();

        $totalPresensi = (clone $presensiQuery)->count();

        $riwayatTerbaru = (clone $presensiQuery)
            ->with('ms_kegiatan_generus')
            ->orderByDesc('tanggal_presensi')
            ->orderByDesc('waktu_hadir')
            ->orderByDesc('presensi_kegiatan_generus_id')
            ->limit(5)
            ->get();

        return view('livewire.generus-portal.dashboard', [
            'generus' => $generus,
            'user' => auth()->user(),
            'totalHadir' => $totalHadir,
            'hadirBulanIni' => $hadirBulanIni,
            'totalPresensi' => $totalPresensi,
            'riwayatTerbaru' => $riwayatTerbaru,
        ]);
    }
}
