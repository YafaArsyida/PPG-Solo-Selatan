<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Reports\LaporanKegiatanEventReportService;
use App\Services\Reports\LaporanKegiatanGlobalReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OperasionalKegiatanGenerus extends Controller
{   
    public function kegiatan()
    {
        return view('OPERASIONAL.laporan-kegiatan.v_index');
    }

    public function cetakLaporanGlobal(
        Request $request,
        LaporanKegiatanGlobalReportService $reportService
    ) {
        $validated = $request->validate([
            'kegiatan' => ['required', 'integer'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
        ]);

        $data = $reportService->getData(
            (int) $validated['kegiatan'],
            $validated['start'] ?? null,
            $validated['end'] ?? null
        );

        abort_unless($data['kegiatan'], 404);

        return Pdf::loadView('reports.laporan-kegiatan.global-report', $data)
            ->setPaper('a4', 'landscape')
            ->download('rekap-global-kehadiran-generus.pdf');
    }

    public function cetakLaporanEvent(
        Request $request,
        LaporanKegiatanEventReportService $reportService
    ) {
        $validated = $request->validate([
            'kegiatan' => ['required', 'integer'],
        ]);

        $data = $reportService->getData((int) $validated['kegiatan']);

        abort_unless($data['kegiatan'], 404);

        return Pdf::loadView('reports.laporan-kegiatan.event-report', $data)
            ->setPaper('a4', 'landscape')
            ->download('laporan-kehadiran-kegiatan-generus.pdf');
    }

    public function kehadiran()
    {
        return view('OPERASIONAL.laporan-kehadiran.v_index');
    }
    
    public function kartu($token)
    {
        return view('OPERASIONAL.presensi-kegiatan-kartu.v_index', [
            'token' => $token
        ]);
    }
    public function manual($token)
    {
        return view('OPERASIONAL.presensi-kegiatan.v_index', [
            'token' => $token
        ]);
    }
}
