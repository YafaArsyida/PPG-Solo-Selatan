<?php

namespace Tests\Feature;

use App\Models\KegiatanGenerus;
use App\Services\Reports\LaporanKegiatanEventAttendanceService;
use App\Services\Reports\LaporanKegiatanGlobalReportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaporanKegiatanEventAttendanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_target_and_realisasi_are_calculated_separately(): void
    {
        [$kegiatanId, $kelompokA, $kelompokB] = $this->createEvent('remaja');

        $targetIds = [];

        for ($i = 1; $i <= 30; $i++) {
            $targetIds[] = $this->createGenerus(
                $i <= 15 ? $kelompokA : $kelompokB,
                '2000-01-01',
                $i % 2 === 0 ? 'perempuan' : 'laki-laki'
            );
        }

        $outsideIds = [];

        for ($i = 1; $i <= 6; $i++) {
            $outsideIds[] = $this->createGenerus(
                $i <= 3 ? $kelompokA : $kelompokB,
                '2018-01-01',
                $i % 2 === 0 ? 'perempuan' : 'laki-laki'
            );
        }

        foreach (array_slice($targetIds, 0, 20) as $generusId) {
            $this->createPresensi($kegiatanId, $generusId, 'hadir');
        }

        foreach (array_slice($targetIds, 20, 2) as $generusId) {
            $this->createPresensi($kegiatanId, $generusId, 'izin');
        }

        foreach (array_slice($outsideIds, 0, 5) as $generusId) {
            $this->createPresensi($kegiatanId, $generusId, 'hadir');
        }

        $this->createPresensi($kegiatanId, $outsideIds[5], 'izin');

        $kegiatan = KegiatanGenerus::findOrFail($kegiatanId);
        $attendanceService = app(LaporanKegiatanEventAttendanceService::class);
        $globalService = app(LaporanKegiatanGlobalReportService::class);

        $summary = $attendanceService->getSummary($kegiatan);
        $list = $attendanceService->getListQuery($kegiatan)->get();
        $global = $globalService->getData($kegiatanId);

        $this->assertSame(25, $summary['hadir']);
        $this->assertSame(3, $summary['izin']);
        $this->assertSame(28, $summary['total']);
        $this->assertCount(28, $list);

        $this->assertSame(30, $global['grandTotal']['jumlah']);
        $this->assertSame(25, $global['grandTotal']['hadir']);
        $this->assertSame(3, $global['grandTotal']['izin']);
        $this->assertSame(20, $global['grandTotal']['hadir_target']);
        $this->assertSame(2, $global['grandTotal']['izin_target']);
        $this->assertSame(66.67, $global['grandTotal']['p_hadir']);
        $this->assertSame(8, $global['grandTotal']['alfa']);
        $this->assertSame(25, $global['grandTotal']['hadir_l'] + $global['grandTotal']['hadir_p']);
        $this->assertSame(3, $global['grandTotal']['izin_l'] + $global['grandTotal']['izin_p']);

        $this->assertSame(
            $global['grandTotal']['hadir'],
            collect($global['rows'])->sum('hadir')
        );
        $this->assertSame(
            $global['grandTotal']['izin'],
            collect($global['rows'])->sum('izin')
        );
        $this->assertSame(
            $global['grandTotal']['jumlah'],
            collect($global['rows'])->sum('jumlah')
        );

        $filtered = $attendanceService->getSummary($kegiatan, [
            'ms_kelompok_id' => $kelompokA,
        ]);

        $this->assertSame(18, $filtered['total']);
    }

    public function test_all_participants_outside_target_are_still_counted(): void
    {
        [$kegiatanId, $kelompok] = $this->createEvent('gp');

        $generusIds = [];

        for ($i = 1; $i <= 5; $i++) {
            $generusId = $this->createGenerus($kelompok, '2000-01-01', 'laki-laki');
            $generusIds[] = $generusId;
            $this->createPresensi($kegiatanId, $generusId, 'hadir');
        }

        $this->assertSame(
            0,
            KegiatanGenerus::findOrFail($kegiatanId)->targetPesertaQuery()->count()
        );

        $global = app(LaporanKegiatanGlobalReportService::class)->getData($kegiatanId);

        $this->assertSame(0, $global['grandTotal']['jumlah']);
        $this->assertSame(5, $global['grandTotal']['hadir']);
        $this->assertSame(0, $global['grandTotal']['hadir_target']);
        $this->assertSame(0.0, $global['grandTotal']['p_hadir']);
        $this->assertCount(1, $global['rows']);
        $this->assertSame(5, $global['rows'][0]['hadir']);

        $this->createPresensi(
            $kegiatanId,
            $generusIds[0],
            'hadir',
            now()->addDay()->format('Y-m-d')
        );

        $summary = app(LaporanKegiatanEventAttendanceService::class)
            ->getSummary(KegiatanGenerus::findOrFail($kegiatanId));

        $this->assertSame(5, $summary['hadir']);
        $this->assertSame(5, $summary['total']);
    }

    public function test_no_realisasi_keeps_target_and_zero_percentage(): void
    {
        [$kegiatanId, $kelompok] = $this->createEvent('remaja');

        for ($i = 1; $i <= 3; $i++) {
            $this->createGenerus($kelompok, '2000-01-01', 'laki-laki');
        }

        $attendanceService = app(LaporanKegiatanEventAttendanceService::class);
        $globalService = app(LaporanKegiatanGlobalReportService::class);

        $kegiatan = KegiatanGenerus::findOrFail($kegiatanId);
        $summary = $attendanceService->getSummary($kegiatan);
        $global = $globalService->getData($kegiatanId);

        $this->assertSame(0, $summary['total']);
        $this->assertSame(3, $summary['alfa']);
        $this->assertSame(3, $summary['target']);
        $this->assertSame(3, $global['grandTotal']['jumlah']);
        $this->assertSame(0, $global['grandTotal']['hadir']);
        $this->assertSame(0, $global['grandTotal']['izin']);
        $this->assertSame(0.0, $global['grandTotal']['p_hadir']);
    }

    public function test_alfa_list_only_contains_target_generus_without_attendance(): void
    {
        [$kegiatanId, $kelompokA, $kelompokB] = $this->createEvent('remaja');

        $targetIds = [];

        for ($i = 1; $i <= 30; $i++) {
            $targetIds[] = $this->createGenerus(
                $i <= 15 ? $kelompokA : $kelompokB,
                '2000-01-01',
                $i % 2 === 0 ? 'perempuan' : 'laki-laki'
            );
        }

        $outsideIds = [];

        for ($i = 1; $i <= 6; $i++) {
            $outsideIds[] = $this->createGenerus(
                $i <= 3 ? $kelompokA : $kelompokB,
                '2018-01-01',
                $i % 2 === 0 ? 'perempuan' : 'laki-laki'
            );
        }

        foreach (array_slice($targetIds, 0, 20) as $generusId) {
            $this->createPresensi($kegiatanId, $generusId, 'hadir');
        }

        foreach (array_slice($targetIds, 20, 2) as $generusId) {
            $this->createPresensi($kegiatanId, $generusId, 'izin');
        }

        foreach (array_slice($outsideIds, 0, 5) as $generusId) {
            $this->createPresensi($kegiatanId, $generusId, 'hadir');
        }

        $this->createPresensi($kegiatanId, $outsideIds[5], 'izin');

        $kegiatan = KegiatanGenerus::findOrFail($kegiatanId);
        $service = app(LaporanKegiatanEventAttendanceService::class);

        $alfa = $service->getAlfa($kegiatan);
        $alfaIds = $alfa->pluck('ms_generus_id')->all();
        $expectedAlfa = array_slice($targetIds, 22);

        $this->assertCount(8, $alfa);
        $this->assertEqualsCanonicalizing($expectedAlfa, $alfaIds);
        $this->assertEmpty(array_intersect($alfaIds, $outsideIds));

        $summary = $service->getSummary($kegiatan);
        $this->assertSame(8, $summary['alfa']);
        $this->assertSame(30, $summary['target']);

        $this->assertCount(
            8,
            $service->getAlfa($kegiatan, ['ms_kelompok_id' => $kelompokB])
        );
        $this->assertCount(
            0,
            $service->getAlfa($kegiatan, ['ms_kelompok_id' => $kelompokA])
        );
        $this->assertSame(
            0,
            $service->getSummary($kegiatan, ['ms_kelompok_id' => $kelompokA])['alfa']
        );
    }

    private function createEvent(string $jenjang): array
    {
        $now = now()->format('Y-m-d H:i:s');

        $desaId = DB::table('ms_desa')->insertGetId([
            'nama_desa' => 'TEST DESA ' . uniqid(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $kelompokA = DB::table('ms_kelompok')->insertGetId([
            'ms_desa_id' => $desaId,
            'nama_kelompok' => 'A',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $kelompokB = DB::table('ms_kelompok')->insertGetId([
            'ms_desa_id' => $desaId,
            'nama_kelompok' => 'B',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $kegiatanId = DB::table('ms_kegiatan_generus')->insertGetId([
            'token' => 'T' . uniqid(),
            'scope' => 'desa',
            'jenjang' => $jenjang,
            'ms_desa_id' => $desaId,
            'nama_kegiatan' => 'TEST EVENT ' . uniqid(),
            'tipe_kegiatan' => 'sekali',
            'tanggal' => now()->format('Y-m-d'),
            'status' => 'selesai',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$kegiatanId, $kelompokA, $kelompokB];
    }

    private function createGenerus(int $kelompokId, string $tanggalLahir, string $gender): int
    {
        $now = now()->format('Y-m-d H:i:s');

        return DB::table('ms_generus')->insertGetId([
            'ms_kelompok_id' => $kelompokId,
            'status_generus' => 'sambung',
            'nama_generus' => 'TEST GENERUS ' . uniqid(),
            'tanggal_lahir' => $tanggalLahir,
            'jenis_kelamin' => $gender,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function createPresensi(
        int $kegiatanId,
        int $generusId,
        string $status,
        ?string $tanggalPresensi = null
    ): void {
        $now = now()->format('Y-m-d H:i:s');

        DB::table('presensi_kegiatan_generus')->insert([
            'ms_kegiatan_generus_id' => $kegiatanId,
            'ms_generus_id' => $generusId,
            'tanggal_presensi' => $tanggalPresensi ?: now()->format('Y-m-d'),
            'waktu_hadir' => $status === 'hadir' ? $now : null,
            'status_hadir' => $status,
            'verifikasi' => 'manual',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
