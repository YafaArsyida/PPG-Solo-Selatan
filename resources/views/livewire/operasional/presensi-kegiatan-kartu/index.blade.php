<div class="row g-4">
    {{-- =================================================
        LEFT : PRESENSI OPERASIONAL
    ================================================== --}}
    <div class="col-lg-8">
        <div class="h-100">
            {{-- PAGE TITLE --}}
            <div class="mb-4">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">
                        <i class="ri-checkbox-circle-line me-1"></i>
                        {{ $kegiatan->jenjang && $kegiatan->jenjang !== 'semua'
                            ? 'Kegiatan ' . ucfirst($kegiatan->jenjang)
                            : 'Semua Jenjang' }}
                    </span>
                </div>

                <h3 class="fw-semibold mb-1">
                    {{ $kegiatan->nama_kegiatan }}
                </h3>

                <p class="text-muted mb-0">
                    <i class="ri-map-pin-line me-1"></i>
                    {{ $kegiatan->lokasi_final['alamat'] ?? '-' }}
                </p>
            </div>

            {{-- =================================================
                STATUS PRESENSI
            ================================================== --}}
            <div class="mb-4">
                <div class="row g-3">
                    {{-- HADIR --}}
                    <div class="col-md-4">
                        <div class="card border shadow-none rounded-4 mb-0 h-100">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar-md flex-shrink-0">
                                            <div class="avatar-title bg-light text-success rounded-circle fs-4">
                                                <i class="ri-checkbox-circle-line"></i>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="text-muted small mb-1">
                                                STATUS
                                            </div>
                                            <div class="fs-5 fw-semibold text-dark">
                                                Hadir
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-end">
                                        <div class="fs-3 fw-bold text-dark">
                                            {{ $totalHadir }}
                                        </div>
                                        <div class="text-muted small">
                                            Generus
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- IZIN --}}
                    <div class="col-md-4">
                        <div class="card border shadow-none rounded-4 mb-0 h-100">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar-md flex-shrink-0">
                                            <div class="avatar-title bg-light text-primary rounded-circle fs-4">
                                                <i class="ri-time-line"></i>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="text-muted small mb-1">
                                                STATUS
                                            </div>
                                            <div class="fs-5 fw-semibold text-dark">
                                                Izin
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-end">
                                        <div class="fs-3 fw-bold text-dark">
                                            {{ $totalIzin }}
                                        </div>
                                        <div class="text-muted small">
                                            Generus
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ALFA --}}
                    <div class="col-md-4">
                        <div class="card border shadow-none rounded-4 mb-0 h-100">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar-md flex-shrink-0">
                                            <div class="avatar-title bg-light text-secondary rounded-circle fs-4">
                                                <i class="ri-close-circle-line"></i>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="text-muted small mb-1">
                                                STATUS
                                            </div>
                                            <div class="fs-5 fw-semibold text-dark">
                                                Alfa
                                            </div>
                                        </div>
                                    </div>

                                    <div class="text-end">
                                        <div class="fs-3 fw-bold text-dark">
                                            {{ $totalAlfa }}
                                        </div>
                                        <div class="text-muted small">
                                            Generus
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- =================================================
                Generus berhasil TAP
            ================================================== --}}
            <div class="card border shadow-none rounded-4 mb-4">
                <div class="card-body p-4 p-xl-5">
                    @if ($lastPresensi && $lastPresensi->ms_generus)
                        @php
                            $generus = $lastPresensi->ms_generus;
                            $inisial = collect(explode(' ', trim($generus->nama_generus)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($kata) => strtoupper(substr($kata, 0, 1)))
                                ->implode('');
                            $verifikasi = $lastPresensi->verifikasi === 'kartu'
                                ? 'SmartCard'
                                : ucfirst($lastPresensi->verifikasi ?? '-');
                        @endphp

                        {{-- HEADER --}}
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <div>
                                <h5 class="fw-semibold mb-1">
                                    Verifikasi Berhasil
                                </h5>
                                <p class="text-muted mb-0">
                                    Kartu generus berhasil diverifikasi dan presensi tercatat
                                </p>
                            </div>

                            <div class="text-success">
                                <i class="ri-checkbox-circle-line fs-5"></i>
                            </div>
                        </div>

                        {{-- IDENTITY --}}
                        <div class="border rounded-4 p-4">
                            <div class="d-flex align-items-center gap-4">
                                {{-- FOTO / INISIAL --}}
                                <div class="flex-shrink-0">
                                    <div class="avatar-xl">
                                        <div class="avatar-title rounded-circle bg-light text-primary fs-2 fw-semibold">
                                            {{ $inisial ?: '-' }}
                                        </div>
                                    </div>
                                </div>

                                {{-- DATA --}}
                                <div class="flex-grow-1">
                                    {{-- NAMA + STATUS --}}
                                    <div class="d-flex align-items-center justify-content-between gap-3 mb-1">
                                        <div>
                                            <h3 class="fw-bold mb-1">
                                                {{ $generus->nama_generus }}
                                            </h3>

                                            <div class="text-muted">
                                                Kelompok {{ $generus->ms_kelompok->nama_kelompok ?? '-' }}
                                            </div>
                                        </div>

                                        <div class="text-end">
                                            <div class="fs-4 fw-bold text-dark">
                                                {{ $lastPresensi->waktu_hadir
                                                    ? \Carbon\Carbon::parse($lastPresensi->waktu_hadir)->format('H:i')
                                                    : '-' }}
                                            </div>

                                            <small class="text-muted">
                                                {{ ucfirst($lastPresensi->status_hadir) }}
                                            </small>
                                        </div>
                                    </div>

                                    <hr class="my-4">

                                    {{-- DETAIL --}}
                                    <div class="row g-3">
                                        <div class="col-sm-6 col-lg-4">
                                            <div class="text-muted small mb-1">
                                                Generus ID
                                            </div>

                                            <div class="fw-semibold">
                                                {{ $generus->ms_generus_id }}
                                            </div>
                                        </div>

                                        <div class="col-sm-6 col-lg-4">
                                            <div class="text-muted small mb-1">
                                                Nomor Kartu
                                            </div>

                                            <div class="fw-semibold">
                                                {{ $generus->nomor_kartu ?? '-' }}
                                            </div>
                                        </div>

                                        <div class="col-sm-6 col-lg-4">
                                            <div class="text-muted small mb-1">
                                                Verifikasi
                                            </div>

                                            <div class="fw-semibold text-success">
                                                <i class="ri-checkbox-circle-line me-1"></i>
                                                {{ $verifikasi }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- EMPTY STATE --}}
                        <div class="text-center py-4">
                            <div class="avatar-lg mx-auto mb-3">
                                <div class="avatar-title bg-light text-muted rounded-circle fs-1">
                                    <i class="ri-bank-card-line"></i>
                                </div>
                            </div>
                            <h5 class="fw-semibold mb-1">
                                Menunggu Kartu
                            </h5>
                            <p class="text-muted mb-0">
                                Belum ada kartu generus yang dipindai pada kegiatan ini
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- =================================================
                NOMOR KARTU
            ================================================== --}}
            <div class="card border shadow-none rounded-4 mb-4">
                <div class="card-body p-4 p-xl-5">
                    <label class="form-label fw-semibold text-dark mb-2">
                        Nomor Kartu
                    </label>

                    <div class="position-relative">
                        <div class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted">
                            <i class="ri-bank-card-line fs-4"></i>
                        </div>

                        <input
                            id="barcodeInput"
                            type="text"
                            inputmode="none"
                            autocomplete="off"
                            wire:model.defer="barcodeInput"
                            wire:keydown.enter.prevent="scanDariBarcode"
                            class="form-control form-control-lg rounded-3 ps-5 py-3 fs-4 fw-semibold text-center"
                            placeholder="Tap kartu generus..."
                            autofocus
                        >
                    </div>

                    <div class="text-center mt-3">
                        <small class="text-muted">
                            <i class="ri-information-line me-1"></i>
                            Tempelkan kartu pada reader presensi
                        </small>

                        <span wire:loading wire:target="scanDariBarcode" class="ms-2 text-primary">
                            <span class="spinner-border spinner-border-sm me-1"></span>
                            Memproses...
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- =================================================
        RIGHT : HISTORY
    ================================================== --}}
    <div class="col-lg-4">
        <div class="card border shadow-none rounded-4 h-100">
            {{-- HEADER --}}
            <div class="card-header bg-transparent border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar-sm">
                        <div class="avatar-title bg-warning-subtle text-warning rounded-circle fs-18">
                            <i class="ri-trophy-line"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold">
                            Ranking Kehadiran
                        </h5>
                        <small>
                            Generus dengan kehadiran terbaik
                        </small>
                    </div>
                </div>
            </div>

            {{-- RANKING --}}
            <div class="card-body p-0">
                @forelse ($rankingKehadiran as $absen)
                    @php
                        $nama = $absen->ms_generus->nama_generus ?? '-';
                        $kelompok = $absen->ms_generus->ms_kelompok->nama_kelompok ?? '-';
                        $verifikasi = $absen->verifikasi === 'kartu' ? 'Kartu' : 'Manual';
                    @endphp

                    <div class="px-4 py-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            {{-- MEDAL / RANK --}}
                            <div class="avatar-sm flex-shrink-0">
                                @if ($loop->iteration === 1)
                                    <div class="avatar-title bg-warning text-white rounded-circle">
                                        <i class="ri-medal-fill fs-5"></i>
                                    </div>
                                @elseif ($loop->iteration === 2)
                                    <div class="avatar-title bg-secondary text-white rounded-circle">
                                        <i class="ri-award-fill fs-5"></i>
                                    </div>
                                @elseif ($loop->iteration === 3)
                                    <div class="avatar-title bg-danger text-white rounded-circle">
                                        <i class="ri-award-line fs-5"></i>
                                    </div>
                                @else
                                    <div class="avatar-title bg-light text-muted rounded-circle fw-semibold">
                                        {{ $loop->iteration }}
                                    </div>
                                @endif
                            </div>

                            {{-- GENERUS --}}
                            <div class="flex-grow-1 min-width-0">
                                <div class="fw-semibold text-body text-truncate">
                                    {{ $nama }}
                                </div>

                                <small class="text-muted">
                                    Kelompok {{ $kelompok }}
                                </small>
                            </div>

                            {{-- JAM --}}
                            <div class="text-end">
                                <div class="fw-bold fs-5 text-dark">
                                    {{ \Carbon\Carbon::parse($absen->waktu_hadir)->format('H:i') }}
                                </div>

                                <small class="text-muted">
                                    {{ $verifikasi }}
                                </small>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-5 px-4">
                        <div class="text-muted">
                            <i class="ri-inbox-line fs-1 d-block mb-2"></i>
                            Belum ada presensi hari ini
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- FOOTER --}}
            <div class="card-footer bg-transparent border-top px-4 py-3">
                <div class="d-flex align-items-center justify-content-between">
                    <small class="text-muted">
                        Urutan berdasarkan waktu hadir
                    </small>

                    <i class="ri-arrow-up-line text-muted"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- =================================================
        SCRIPT
    ================================================== --}}
    <script>
        function focusBarcodeInput() {
            const input = document.getElementById('barcodeInput');

            if (input) {
                input.focus();
            }
        }

        document.addEventListener('DOMContentLoaded', focusBarcodeInput);

        document.addEventListener('livewire:load', function () {
            Livewire.on('focusBarcode', focusBarcodeInput);
            focusBarcodeInput();
        });
    </script>
</div>
