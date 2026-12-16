<?php

namespace App\Http\Controllers;

use App\Models\PresensiKegiatanGenerus;

class GenerusPortalController extends Controller
{
    public function dashboard()
    {
        return view('GENERUS.dashboard.v_index');
    }

    public function riwayat()
    {
        return view('GENERUS.riwayat.v_index');
    }

    public function riwayatDetail($presensiId)
    {
        $generus = auth()->user()
            ->generus()
            ->firstOrFail();

        $presensi = PresensiKegiatanGenerus::query()
            ->with([
                'ms_kegiatan_generus.ms_kelompok',
                'ms_kegiatan_generus.ms_desa',
                'ms_kegiatan_generus.ms_daerah',
            ])
            ->where('ms_generus_id', $generus->ms_generus_id)
            ->where('presensi_kegiatan_generus_id', $presensiId)
            ->firstOrFail();

        return view('GENERUS.riwayat-detail.v_index', [
            'presensi' => $presensi,
        ]);
    }

    public function profil()
    {
        return view('GENERUS.profil.v_index');
    }

    public function scan()
    {
        return view('GENERUS.scan.v_index');
    }

    public function akunTidakValid()
    {
        return view('GENERUS.akun-tidak-valid.v_index');
    }
}
