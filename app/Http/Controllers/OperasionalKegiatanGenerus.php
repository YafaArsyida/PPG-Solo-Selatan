<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Livewire\Concerns\AuthorizesDataScope;
use App\Models\KegiatanGenerus as KegiatanGenerusModel;
use App\Models\Kelompok;
use App\Services\Reports\LaporanKegiatanEventAttendanceService;
use App\Services\Reports\LaporanKegiatanEventReportService;
use App\Services\Reports\LaporanKegiatanGlobalReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class OperasionalKegiatanGenerus extends Controller
{
    use AuthorizesDataScope;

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

        $this->ensureKegiatanAccessible((int) $validated['kegiatan']);

        $data = $reportService->getData(
            (int) $validated['kegiatan'],
            $validated['start'] ?? null,
            $validated['end'] ?? null,
            $this->accessibleKelompokIds()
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

        $this->ensureKegiatanAccessible((int) $validated['kegiatan']);

        $data = $reportService->getData(
            (int) $validated['kegiatan'],
            $this->accessibleKelompokIds()
        );

        abort_unless($data['kegiatan'], 404);

        return Pdf::loadView('reports.laporan-kegiatan.event-report', $data)
            ->setPaper('a4', 'landscape')
            ->download('laporan-kehadiran-kegiatan-generus.pdf');
    }

    public function cetakKehadiranEvent(
        Request $request,
        LaporanKegiatanEventAttendanceService $attendanceService
    ) {
        $validated = $request->validate([
            'kegiatan' => ['required', 'integer'],
            'search' => ['nullable', 'string', 'max:150'],
            'gender' => ['nullable', 'in:laki-laki,perempuan'],
            'ms_kelompok_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:hadir,izin,alfa'],
        ]);

        $this->ensureKegiatanAccessible((int) $validated['kegiatan']);
        $this->ensureKelompokAccessible($validated['ms_kelompok_id'] ?? null);

        $kegiatan = KegiatanGenerusModel::find((int) $validated['kegiatan']);
        abort_unless($kegiatan, 404);

        $filters = [
            'search' => $validated['search'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'ms_kelompok_id' => $validated['ms_kelompok_id'] ?? null,
            'allowed_kelompok_ids' => $this->accessibleKelompokIds(),
        ];

        $status = $validated['status'] ?? null;

        $generus = $status === 'alfa'
            ? $attendanceService->getAlfaQuery($kegiatan, $filters)->get()
            : $attendanceService->getListQuery($kegiatan, $filters)->get();

        $summary = $attendanceService->getSummary($kegiatan, $filters);

        $namaKelompokFilter = !empty($validated['ms_kelompok_id'])
            ? Kelompok::find($validated['ms_kelompok_id'])?->nama_kelompok
            : null;

        return Pdf::loadView('reports.laporan-kegiatan.event-attendance', [
            'kegiatan' => $kegiatan,
            'generus' => $generus,
            'summary' => $summary,
            'search' => $validated['search'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'namaKelompokFilter' => $namaKelompokFilter,
            'status' => $status,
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
            'token' => $token,
            'kegiatanId' => null,
            'editMode' => false,
        ]);
    }

    public function editPresensi($kegiatan)
    {
        $this->ensureKegiatanManageable($kegiatan);

        $model = KegiatanGenerusModel::findOrFail($kegiatan);

        abort_unless(
            $model->status === 'selesai',
            403,
            'Edit presensi hanya tersedia untuk kegiatan yang sudah ditutup.'
        );

        return view('OPERASIONAL.presensi-kegiatan.v_index', [
            'token' => null,
            'kegiatanId' => $model->ms_kegiatan_generus_id,
            'editMode' => true,
        ]);
    }
}
