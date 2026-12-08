<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\KegiatanGenerus as KegiatanGenerusModel;
use App\Models\Kelompok;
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

    public function cetakKehadiranEvent(Request $request)
    {
        $validated = $request->validate([
            'kegiatan' => ['required', 'integer'],
            'search' => ['nullable', 'string', 'max:150'],
            'gender' => ['nullable', 'in:laki-laki,perempuan'],
            'ms_kelompok_id' => ['nullable', 'integer'],
        ]);

        $kegiatan = KegiatanGenerusModel::find((int) $validated['kegiatan']);
        abort_unless($kegiatan, 404);

        $generus = $kegiatan->kehadiranPesertaQuery()
            ->with([
                'ms_kelompok',
                'presensi_kegiatan_generus' => function ($query) use ($kegiatan) {
                    $query->where('ms_kegiatan_generus_id', $kegiatan->getKey())
                        ->orderByDesc('waktu_hadir');
                },
            ])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where('nama_generus', 'like', '%' . $search . '%');
            })
            ->when($validated['gender'] ?? null, function ($query, $gender) {
                $query->where('jenis_kelamin', $gender);
            })
            ->when($validated['ms_kelompok_id'] ?? null, function ($query, $kelompokId) {
                $query->where('ms_kelompok_id', $kelompokId);
            })
            ->orderByRaw(
                "CASE COALESCE((
                    SELECT status_hadir
                    FROM presensi_kegiatan_generus
                    WHERE presensi_kegiatan_generus.ms_generus_id = ms_generus.ms_generus_id
                        AND presensi_kegiatan_generus.ms_kegiatan_generus_id = ?
                    ORDER BY presensi_kegiatan_generus.waktu_hadir DESC,
                        presensi_kegiatan_generus.presensi_kegiatan_generus_id DESC
                    LIMIT 1
                ), 'alfa')
                    WHEN 'hadir' THEN 1
                    WHEN 'izin' THEN 2
                    WHEN 'sakit' THEN 3
                    WHEN 'alfa' THEN 4
                    ELSE 3
                END",
                [$kegiatan->getKey()]
            )
            ->orderBy('nama_generus')
            ->get();

        $namaKelompokFilter = !empty($validated['ms_kelompok_id'])
            ? Kelompok::find($validated['ms_kelompok_id'])?->nama_kelompok
            : null;

        return Pdf::loadView('reports.laporan-kegiatan.event-attendance', [
            'kegiatan' => $kegiatan,
            'generus' => $generus,
            'search' => $validated['search'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'namaKelompokFilter' => $namaKelompokFilter,
            'dicetakPada' => now()->format('d/m/Y H:i'),
        ])
            ->setPaper('a4', 'landscape')
            ->download('kehadiran-generus-' . $kegiatan->getKey() . '.pdf');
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
