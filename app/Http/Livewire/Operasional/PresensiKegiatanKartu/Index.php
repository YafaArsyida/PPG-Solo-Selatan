<?php

namespace App\Http\Livewire\Operasional\PresensiKegiatanKartu;

use App\Http\Controllers\HelperController;
use App\Models\Generus;
use App\Models\KegiatanGenerus;
use App\Models\PresensiKegiatanGenerus;
use Carbon\Carbon;
use Livewire\Component;

class Index extends Component
{
    public $token;

    public $kegiatan;

    public $barcodeInput = '';

    public $lastPresensi = null;

    public $rankingKehadiran = [];

    public $totalHadir = 0;

    public $totalIzin = 0;

    public $totalAlfa = 0;

    public function mount($token)
    {
        $this->token = $token;

        $this->kegiatan = KegiatanGenerus::with([
            'ms_desa',
            'ms_kelompok',
        ])
            ->where('token', $token)
            ->where('status', 'aktif')
            ->first();

        if (! $this->kegiatan) {
            abort(404);
        }

        $this->refreshData();
    }

    protected function tanggalPresensi(): string
    {
        return Carbon::today()->toDateString();
    }

    public function refreshData()
    {
        $this->loadRingkasan();
        $this->loadRankingKehadiran();
        $this->loadLastPresensi();
    }

    /**
     * Query presensi khusus untuk tanggal hari ini pada kegiatan ini.
     */
    protected function presensiHariIni()
    {
        return PresensiKegiatanGenerus::query()
            ->where('ms_kegiatan_generus_id', $this->kegiatan->ms_kegiatan_generus_id)
            ->whereDate('tanggal_presensi', $this->tanggalPresensi());
    }

    protected function loadRingkasan()
    {
        $this->totalHadir = (clone $this->presensiHariIni())
            ->where('status_hadir', 'hadir')
            ->count();

        $this->totalIzin = (clone $this->presensiHariIni())
            ->where('status_hadir', 'izin')
            ->count();

        $sakit = (clone $this->presensiHariIni())
            ->where('status_hadir', 'sakit')
            ->count();

        $target = $this->kegiatan->targetPeserta();

        $this->totalAlfa = max(
            0,
            $target - ($this->totalHadir + $this->totalIzin + $sakit)
        );
    }

    protected function loadRankingKehadiran()
    {
        $this->rankingKehadiran = $this->presensiHariIni()
            ->with(['ms_generus.ms_kelompok'])
            ->where('status_hadir', 'hadir')
            ->orderBy('waktu_hadir')
            ->limit(10)
            ->get();
    }

    protected function loadLastPresensi()
    {
        $this->lastPresensi = $this->presensiHariIni()
            ->with(['ms_generus.ms_kelompok'])
            ->orderBy('waktu_hadir', 'desc')
            ->first();
    }

    public function scanDariBarcode()
    {
        $kodeKartu = trim((string) $this->barcodeInput);

        if ($kodeKartu === '') {
            $this->resetInput();

            return;
        }

        $generus = Generus::with('ms_kelompok')
            ->where('nomor_kartu', $kodeKartu)
            ->first();

        if (! $generus) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Kartu tidak valid atau generus tidak terdaftar',
            ]);
            $this->resetInput();

            return;
        }

        if (! $this->isPesertaKegiatan($generus)) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => 'Generus tidak termasuk peserta kegiatan ini',
            ]);
            $this->resetInput();

            return;
        }

        if ($pesanTanggal = $this->validasiTanggalKegiatan()) {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => $pesanTanggal,
            ]);
            $this->resetInput();

            return;
        }

        $lokasi = $this->kegiatan->lokasi_final;

        $presensi = PresensiKegiatanGenerus::firstOrCreate(
            [
                'ms_kegiatan_generus_id' => $this->kegiatan->ms_kegiatan_generus_id,
                'ms_generus_id' => $generus->ms_generus_id,
                'tanggal_presensi' => $this->tanggalPresensi(),
            ],
            [
                'waktu_hadir' => now(),
                'status_hadir' => 'hadir',
                'verifikasi' => 'kartu',
                'deskripsi' => 'Presensi via kartu '.$kodeKartu,

                // snapshot lokasi
                'tempat' => $lokasi['tempat'],
                'alamat' => $lokasi['alamat'],
                'peta' => $lokasi['peta'],
            ]
        );

        if ($presensi->wasRecentlyCreated) {
            $this->dispatchBrowserEvent('alertify-success', [
                'message' => 'Presensi berhasil: '.$generus->nama_generus,
            ]);
        } else {
            $this->dispatchBrowserEvent('alertify-error', [
                'message' => $generus->nama_generus.' sudah presensi hari ini',
            ]);
        }

        $this->resetInput();
        $this->refreshData();
    }

    /**
     * Pastikan generus termasuk target peserta kegiatan
     * (status sambung, scope, dan jenjang usia).
     */
    protected function isPesertaKegiatan(Generus $generus): bool
    {
        if ($generus->status_generus !== 'sambung') {
            return false;
        }

        if ($this->kegiatan->scope === 'desa' && $this->kegiatan->ms_desa_id) {
            $desaId = $generus->ms_kelompok?->ms_desa_id;

            if ((int) $desaId !== (int) $this->kegiatan->ms_desa_id) {
                return false;
            }
        }

        if ($this->kegiatan->scope === 'kelompok' && $this->kegiatan->ms_kelompok_id) {
            if ((int) $generus->ms_kelompok_id !== (int) $this->kegiatan->ms_kelompok_id) {
                return false;
            }
        }

        if ($this->kegiatan->jenjang && $this->kegiatan->jenjang !== 'semua') {
            [$min, $max] = Generus::jenjangUsiaMap()[$this->kegiatan->jenjang] ?? [0, 100];

            $usia = $generus->usia;

            if ($usia === null || $usia < $min || $usia > $max) {
                return false;
            }
        }

        return true;
    }

    /**
     * Validasi tanggal sesuai tipe kegiatan.
     * Mengembalikan pesan error bila tidak valid, null bila valid.
     */
    protected function validasiTanggalKegiatan(): ?string
    {
        $today = Carbon::today();

        switch ($this->kegiatan->tipe_kegiatan) {
            case 'rutin':
                $hariMap = [
                    1 => 'senin',
                    2 => 'selasa',
                    3 => 'rabu',
                    4 => 'kamis',
                    5 => 'jumat',
                    6 => 'sabtu',
                    7 => 'minggu',
                ];

                $hariIni = $hariMap[$today->dayOfWeekIso] ?? null;
                $hariRutin = $this->kegiatan->hari_rutin ?? [];

                if (! in_array($hariIni, $hariRutin)) {
                    return 'Presensi hanya bisa dilakukan pada hari kegiatan: '.
                        ($this->kegiatan->hari_label ?? '-');
                }

                break;

            case 'khusus':
                $jadwal = collect($this->kegiatan->jadwal_khusus ?? [])
                    ->pluck('tanggal')
                    ->filter()
                    ->map(fn ($tanggal) => Carbon::parse($tanggal)->toDateString());

                if (! $jadwal->contains($today->toDateString())) {
                    return 'Presensi hanya bisa dilakukan sesuai jadwal kegiatan';
                }

                break;

            case 'sekali':
            default:
                if (! $this->kegiatan->tanggal) {
                    break;
                }

                $tanggalKegiatan = Carbon::parse($this->kegiatan->tanggal)->toDateString();

                if ($today->toDateString() !== $tanggalKegiatan) {
                    return 'Presensi hanya bisa dilakukan di tanggal kegiatan: '.
                        HelperController::formatTanggalIndonesia($tanggalKegiatan, 'd F Y');
                }

                break;
        }

        return null;
    }

    protected function resetInput()
    {
        $this->barcodeInput = '';
        $this->emit('focusBarcode');
    }

    public function render()
    {
        return view('livewire.operasional.presensi-kegiatan-kartu.index');
    }
}
