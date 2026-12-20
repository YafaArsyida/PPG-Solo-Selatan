
<div wire:ignore.self class="modal fade" id="ModalDetailKegiatan" tabindex="-1"
    aria-labelledby="ModalDetailKegiatanLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            {{-- HEADER --}}
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm flex-shrink-0">
                        <div class="avatar-title rounded-circle fs-18
                            @if ($kegiatan?->tipe_kegiatan === 'rutin')
                                bg-success-subtle text-success
                            @elseif ($kegiatan?->tipe_kegiatan === 'khusus')
                                bg-warning-subtle text-warning
                            @else
                                bg-primary-subtle text-primary
                            @endif">

                            @if ($kegiatan?->tipe_kegiatan === 'rutin')
                                <i class="ri-repeat-line"></i>
                            @elseif ($kegiatan?->tipe_kegiatan === 'khusus')
                                <i class="ri-calendar-check-line"></i>
                            @else
                                <i class="ri-calendar-event-line"></i>
                            @endif
                        </div>
                    </div>

                    <div>
                        <h5 class="modal-title fw-bold mb-1" id="ModalDetailKegiatanLabel">
                            Detail Kegiatan Generus
                        </h5>
                        <small class="text-muted">
                            Informasi lengkap kegiatan, lokasi, dan akses presensi peserta.
                        </small>
                    </div>
                </div>

                <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto"
                    data-bs-dismiss="modal" aria-label="Tutup">
                    <i class="ri-close-line fs-18"></i>
                </button>
            </div>

            {{-- BODY --}}
            <div wire:loading.flex wire:target="KegiatanDetail"
                class="modal-body flex-column align-items-center justify-content-center text-center py-5">
                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                <div class="text-muted fs-13 mt-2">
                    Memuat data...
                </div>
            </div>
            @if ($kegiatan)
                <div class="modal-body p-4">

                    {{-- IDENTITAS KEGIATAN --}}
                    <div class="text-center py-3 mb-3">
                        <div class="avatar-lg mx-auto mb-3">
                            <div class="avatar-title rounded-circle fs-24
                                @if ($kegiatan->tipe_kegiatan === 'rutin')
                                    bg-success-subtle text-success
                                @elseif ($kegiatan->tipe_kegiatan === 'khusus')
                                    bg-warning-subtle text-warning
                                @else
                                    bg-primary-subtle text-primary
                                @endif">

                                @if ($kegiatan->tipe_kegiatan === 'rutin')
                                    <i class="ri-repeat-line"></i>
                                @elseif ($kegiatan->tipe_kegiatan === 'khusus')
                                    <i class="ri-calendar-check-line"></i>
                                @else
                                    <i class="ri-calendar-event-line"></i>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap mb-2">
                            <span class="badge rounded-pill px-3 py-2
                                @if ($kegiatan->tipe_kegiatan === 'rutin')
                                    bg-success-subtle text-success
                                @elseif ($kegiatan->tipe_kegiatan === 'khusus')
                                    bg-warning-subtle text-warning
                                @else
                                    bg-primary-subtle text-primary
                                @endif">

                                @if ($kegiatan->tipe_kegiatan === 'rutin')
                                    <i class="ri-repeat-line me-1"></i>
                                    Kegiatan Rutin
                                @elseif ($kegiatan->tipe_kegiatan === 'khusus')
                                    <i class="ri-calendar-check-line me-1"></i>
                                    Kegiatan Khusus
                                @else
                                    <i class="ri-calendar-event-line me-1"></i>
                                    Event Sekali
                                @endif
                            </span>

                            <span class="badge bg-dark-subtle text-dark rounded-pill px-3 py-2">
                                {{ ucfirst($kegiatan->scope) }}
                            </span>
                        </div>

                        <h5 class="fw-bold text-dark mb-2 text-break">
                            {{ $kegiatan->nama_kegiatan }}
                        </h5>

                        @if ($kegiatan->deskripsi)
                            <p class="text-muted small mb-0 text-break" style="white-space: pre-line;">
                                {{ $kegiatan->deskripsi }}
                            </p>
                        @endif
                    </div>

                    {{-- RINGKASAN KEGIATAN --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <h6 class="fw-semibold mb-3">
                            <i class="ri-information-line text-primary me-1"></i>
                            Ringkasan Kegiatan
                        </h6>

                        <div class="row g-3">
                            <div class="col-6">
                                <div class="text-muted small mb-1">
                                    Terakhir Diperbarui
                                </div>
                                <div class="fw-medium text-dark">
                                    <i class="ri-time-line text-primary me-1"></i>
                                    {{ $kegiatan->updated_at?->format('d M Y') ?? '-' }}
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="text-muted small mb-1">
                                    Jenjang Peserta
                                </div>
                                <div class="fw-medium text-dark">
                                    <i class="ri-group-line text-primary me-1"></i>
                                    {{ ucfirst($kegiatan->jenjang ?? 'Semua Jenjang') }}
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="text-muted small mb-1">
                                    Target Peserta
                                </div>
                                <div class="fw-medium text-dark">
                                    <i class="ri-user-star-line text-primary me-1"></i>
                                    {{ $kegiatan->targetPeserta() ?? '-' }} Peserta
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- JADWAL KEGIATAN --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="avatar-sm flex-shrink-0">
                                <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                    <i class="ri-calendar-check-line fs-18"></i>
                                </div>
                            </div>
                            <div>
                                <h6 class="fw-semibold mb-1">Jadwal Kegiatan</h6>
                                <small class="text-muted">
                                    Informasi waktu pelaksanaan kegiatan.
                                </small>
                            </div>
                        </div>

                        <div class="vstack gap-3">

                            {{-- TANGGAL / HARI --}}
                            <div>
                                <div class="text-muted small mb-1">
                                    Tanggal / Hari
                                </div>
                                <div class="fw-medium text-dark">
                                    @if ($kegiatan->tipe_kegiatan === 'sekali')
                                        {{ $kegiatan->tanggal
                                            ? \App\Http\Controllers\HelperController::formatTanggalIndonesia(
                                                $kegiatan->tanggal,
                                                'd F Y'
                                            )
                                            : '-' }}
                                    @elseif ($kegiatan->tipe_kegiatan === 'rutin')
                                        {{ $kegiatan->hari_label ?: '-' }}
                                    @elseif ($kegiatan->tipe_kegiatan === 'khusus')
                                        {{ count($kegiatan->jadwal_khusus ?? []) }} Jadwal Khusus
                                    @endif
                                </div>
                            </div>

                            <div class="border-top"></div>

                            {{-- WAKTU PELAKSANAAN --}}
                            <div>
                                <div class="text-muted small mb-1">
                                    Waktu Pelaksanaan
                                </div>
                                <div class="fw-medium text-dark">
                                    @if ($kegiatan->tipe_kegiatan === 'khusus')
                                        Lihat Jadwal Khusus
                                    @else
                                        {{ $kegiatan->waktu ?? '-' }}
                                    @endif
                                </div>
                            </div>

                            {{-- JADWAL KHUSUS --}}
                            @if ($kegiatan->tipe_kegiatan === 'khusus')
                                <div class="border rounded-3 p-3">
                                    <div class="text-muted small mb-2">
                                        Jadwal Pelaksanaan
                                    </div>

                                    @foreach ($kegiatan->jadwal_khusus as $jadwal)
                                        <div class="d-flex justify-content-between align-items-center gap-3 py-2 border-bottom">
                                            <span class="text-dark small">
                                                <i class="ri-calendar-line text-primary me-1"></i>
                                                {{ \App\Http\Controllers\HelperController::formatTanggalIndonesia(
                                                    $jadwal['tanggal'],
                                                    'd F Y'
                                                ) }}
                                            </span>

                                            <span class="fw-semibold text-dark small text-nowrap">
                                                {{ $jadwal['waktu'] }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="border-top"></div>

                            {{-- JENJANG --}}
                            <div>
                                <div class="text-muted small mb-1">
                                    Jenjang Peserta
                                </div>
                                <div class="fw-medium text-dark text-uppercase">
                                    {{ ucfirst($kegiatan->jenjang ?? 'Semua') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- LOKASI KEGIATAN --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="avatar-sm flex-shrink-0">
                                <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                                    <i class="ri-map-pin-2-line fs-18"></i>
                                </div>
                            </div>
                            <div>
                                <h6 class="fw-semibold mb-1">Lokasi Kegiatan</h6>
                                <small class="text-muted">
                                    Detail lingkup dan lokasi kegiatan.
                                </small>
                            </div>
                        </div>

                        <div class="vstack gap-3">

                            {{-- LINGKUP --}}
                            <div>
                                <div class="text-muted small mb-1">
                                    Lingkup Kegiatan
                                </div>
                                <div class="fw-medium text-dark">
                                    @if ($kegiatan->scope === 'daerah')
                                        Daerah Solo Selatan
                                    @elseif ($kegiatan->scope === 'desa')
                                        Desa {{ $kegiatan->ms_desa->nama_desa ?? '-' }}
                                    @elseif ($kegiatan->scope === 'kelompok')
                                        Kelompok {{ $kegiatan->ms_kelompok->nama_kelompok ?? '-' }}
                                        <span class="text-muted fw-normal">
                                            (Desa {{ $kegiatan->ms_kelompok->ms_desa->nama_desa ?? '-' }})
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="border-top"></div>

                            {{-- TEMPAT --}}
                            <div>
                                <div class="text-muted small mb-1">
                                    Tempat
                                </div>
                                <div class="fw-medium text-dark text-break">
                                    {{ $kegiatan->lokasi_final['tempat'] ?? '-' }}
                                </div>
                            </div>

                            <div class="border-top"></div>

                            {{-- ALAMAT --}}
                            <div>
                                <div class="text-muted small mb-1">
                                    Alamat
                                </div>
                                <div class="fw-medium text-dark text-break">
                                    {{ $kegiatan->lokasi_final['alamat'] ?? '-' }}
                                </div>
                            </div>

                            {{-- GOOGLE MAPS --}}
                            @if ($kegiatan->lokasi_final['peta'])
                                <div>
                                    <a href="{{ $kegiatan->lokasi_final['peta'] }}" target="_blank"
                                        class="btn btn-light border rounded-pill px-3">
                                        <i class="ri-map-pin-line me-1"></i>
                                        Buka Google Maps
                                        <i class="ri-external-link-line ms-1"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- AKSES DAN DOKUMEN --}}
                    <div class="border rounded-4 p-3">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="avatar-sm flex-shrink-0">
                                <div class="avatar-title bg-info-subtle text-info rounded-circle">
                                    <i class="ri-links-line fs-18"></i>
                                </div>
                            </div>
                            <div>
                                <h6 class="fw-semibold mb-1">Akses & Dokumen</h6>
                                <small class="text-muted">
                                    Pengumuman, laporan, dan akses presensi kegiatan.
                                </small>
                            </div>
                        </div>

                        <div class="row g-3">

                            {{-- PENGUMUMAN --}}
                            <div class="col-12">
                                <div class="border rounded-4 p-3 h-100">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="avatar-sm flex-shrink-0">
                                            <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                                <i class="mdi mdi-whatsapp fs-18"></i>
                                            </div>
                                        </div>

                                        <div class="min-w-0">
                                            <div class="text-muted small mb-1">
                                                Pengumuman
                                            </div>

                                            <a href="#" wire:click.prevent="kegiatanPengumuman({{ $kegiatan->ms_kegiatan_generus_id }})"
                                                class="fw-semibold text-success">
                                                Cetak Pengumuman
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- PRESENSI KARTU --}}
                            <div class="col-12">
                                <div class="border rounded-4 p-3 h-100">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="avatar-sm flex-shrink-0">
                                            <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                                <i class="mdi mdi-qrcode fs-18"></i>
                                            </div>
                                        </div>

                                        <div class="min-w-0">
                                            <div class="text-muted small mb-1">
                                                Presensi Kartu
                                            </div>

                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <a href="{{ route('operasional.presensi-kegiatan-kartu', $kegiatan->token) }}"
                                                    target="_blank" class="fw-semibold text-primary">
                                                    Buka Presensi
                                                </a>

                                                <button type="button"
                                                    class="btn btn-sm btn-light btn-icon rounded-circle"
                                                    title="Salin URL"
                                                    onclick="copyToClipboard('{{ route('operasional.presensi-kegiatan-kartu', $kegiatan->token) }}')">
                                                    <i class="mdi mdi-content-copy"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- PRESENSI MANUAL --}}
                            <div class="col-12">
                                <div class="border rounded-4 p-3 h-100">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="avatar-sm flex-shrink-0">
                                            <div class="avatar-title bg-secondary-subtle text-secondary rounded-circle">
                                                <i class="mdi mdi-account-edit-outline fs-18"></i>
                                            </div>
                                        </div>

                                        <div class="min-w-0">
                                            <div class="text-muted small mb-1">
                                                Presensi Manual
                                            </div>

                                            @if ($kegiatan->status == 'selesai')
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="fw-semibold text-muted">
                                                        Presensi Ditutup
                                                    </span>

                                                    <button type="button"
                                                        class="btn btn-sm btn-light btn-icon rounded-circle"
                                                        disabled title="Kegiatan telah selesai">
                                                        <i class="ri-lock-line"></i>
                                                    </button>

                                                    @if (auth()->user()?->canManageKegiatan($kegiatan))
                                                        <a href="{{ route('operasional.presensi-kegiatan.edit', $kegiatan->ms_kegiatan_generus_id) }}"
                                                            target="_blank"
                                                            class="btn btn-sm btn-soft-primary rounded-pill px-3">
                                                            <i class="ri-pencil-line me-1"></i>
                                                            Edit Presensi
                                                        </a>
                                                    @endif
                                                </div>
                                            @else
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <a href="{{ route('operasional.presensi-kegiatan', $kegiatan->token) }}"
                                                        target="_blank" class="fw-semibold text-secondary">
                                                        Buka Presensi
                                                    </a>

                                                    <button type="button"
                                                        class="btn btn-sm btn-light btn-icon rounded-circle"
                                                        title="Salin URL"
                                                        onclick="copyToClipboard('{{ route('operasional.presensi-kegiatan', $kegiatan->token) }}')">
                                                        <i class="mdi mdi-content-copy"></i>
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    {{-- PRESENSI QR GENERUS --}}
                    <div class="border rounded-4 p-3 mt-3">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="avatar-sm flex-shrink-0">
                                <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                    <i class="ri-qr-code-line fs-18"></i>
                                </div>
                            </div>
                            <div>
                                <h6 class="fw-semibold mb-1">Presensi QR Generus</h6>
                                <small class="text-muted">
                                    Satu QR untuk satu kegiatan. Generus wajib login saat memindai QR.
                                </small>
                            </div>
                        </div>

                        @if ($qrErrorMessage)
                            <div class="alert alert-danger border-0 rounded-3 py-2 px-3 mb-3 fs-13">
                                {{ $qrErrorMessage }}
                            </div>
                        @endif

                        @if (! $showQr)
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2">
                                <button type="button" class="btn btn-primary rounded-pill px-3"
                                    wire:click="tampilkanQr" wire:loading.attr="disabled"
                                    wire:target="tampilkanQr">
                                    <i class="ri-qr-code-line me-1"></i>
                                    Tampilkan QR
                                </button>
                                <span class="text-muted fs-13">
                                    QR belum dibuat untuk sesi ini.
                                </span>
                            </div>
                        @else
                            <div class="d-flex flex-column align-items-center text-center">
                                @if ($qrStatus === 'aktif')
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">
                                        <i class="ri-checkbox-circle-line me-1"></i>
                                        QR Aktif
                                    </span>
                                @elseif ($qrStatus === 'kedaluwarsa')
                                    <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2">
                                        <i class="ri-time-line me-1"></i>
                                        QR Kedaluwarsa
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2">
                                        <i class="ri-lock-line me-1"></i>
                                        Kegiatan Tidak Aktif
                                    </span>
                                @endif

                                <div id="qr-kegiatan-preview" wire:ignore
                                    class="qr-kegiatan-box my-3 p-2 bg-white border rounded-3 d-inline-block"></div>

                                <div class="text-muted small mb-1">Berlaku sampai</div>
                                <div class="fw-semibold text-dark mb-2">{{ $qrExpiresAt }}</div>

                                @if ($qrStatus === 'nonaktif')
                                    <div class="alert alert-warning border-0 rounded-3 py-2 px-3 mb-3 fs-13">
                                        Kegiatan tidak aktif. QR tidak dapat digunakan untuk presensi.
                                    </div>
                                @elseif ($qrStatus === 'kedaluwarsa')
                                    <div class="alert alert-warning border-0 rounded-3 py-2 px-3 mb-3 fs-13">
                                        Masa berlaku QR sudah berakhir sesuai jadwal kegiatan.
                                    </div>
                                @endif

                                <div class="d-flex flex-wrap justify-content-center gap-2">
                                    <button type="button" class="btn btn-soft-primary rounded-pill px-3"
                                        onclick="openQrKegiatanFullscreen()">
                                        <i class="ri-fullscreen-line me-1"></i>
                                        Perbesar
                                    </button>
                                    <button type="button" class="btn btn-light border rounded-pill px-3"
                                        onclick="openQrKegiatanFullscreen(); printQrKegiatan()">
                                        <i class="ri-printer-line me-1"></i>
                                        Cetak
                                    </button>
                                    <button type="button" class="btn btn-light border rounded-pill px-3"
                                        onclick="copyToClipboard(@js($qrUrl))">
                                        <i class="ri-file-copy-line me-1"></i>
                                        Salin URL
                                    </button>
                                </div>

                                <div class="text-muted fs-12 mt-2 text-break" style="max-width: 100%;">
                                    {{ $qrUrl }}
                                </div>

                                <button type="button" class="btn btn-link btn-sm text-muted mt-1"
                                    wire:click="sembunyikanQr">
                                    Sembunyikan QR
                                </button>
                            </div>
                        @endif
                    </div>

                </div>
            @endif

            {{-- FOOTER --}}
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4"
                    data-bs-dismiss="modal">
                    <i class="ri-close-line me-1"></i>
                    Tutup
                </button>
            </div>

        </div>
    </div>

    @if ($showQr && $kegiatan)
        <div id="qrKegiatanFullscreen" class="qr-fullscreen d-none" role="dialog" aria-modal="true"
            aria-label="Tampilan QR Kegiatan">
            <div class="qr-fullscreen-card" id="qrKegiatanPrintArea">
                <button type="button" class="btn btn-light btn-icon rounded-circle qr-fullscreen-close qr-no-print"
                    onclick="closeQrKegiatanFullscreen()" aria-label="Tutup">
                    <i class="ri-close-line fs-18"></i>
                </button>

                <div class="text-uppercase text-muted small fw-semibold mb-1">Presensi QR Generus</div>
                <h4 class="fw-bold mb-1 text-break">{{ $kegiatan->nama_kegiatan }}</h4>
                <div class="text-muted small mb-3">
                    Scan QR ini melalui portal Generus setelah login.
                </div>

                <div id="qr-kegiatan-large" wire:ignore
                    class="qr-kegiatan-box p-3 bg-white border rounded-4 d-inline-block mb-3"></div>

                <div class="small text-muted mb-1">Berlaku sampai</div>
                <div class="fw-semibold text-dark mb-3">{{ $qrExpiresAt }}</div>

                <div class="d-flex flex-wrap justify-content-center gap-2 qr-no-print">
                    <button type="button" class="btn btn-primary rounded-pill px-4"
                        onclick="printQrKegiatan()">
                        <i class="ri-printer-line me-1"></i>
                        Cetak QR
                    </button>
                    <button type="button" class="btn btn-light border rounded-pill px-4"
                        onclick="closeQrKegiatanFullscreen()">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <style>
        .qr-fullscreen {
            position: fixed;
            inset: 0;
            z-index: 1090;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            overflow-y: auto;
            background: rgba(15, 23, 42, .85);
        }

        .qr-fullscreen-card {
            position: relative;
            width: 100%;
            max-width: 560px;
            padding: 1.5rem;
            text-align: center;
            background: #fff;
            border-radius: 1rem;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .35);
        }

        .qr-fullscreen-close {
            position: absolute;
            top: .75rem;
            right: .75rem;
        }

        .qr-kegiatan-box img,
        .qr-kegiatan-box canvas {
            max-width: 100%;
            height: auto !important;
            margin: 0 auto;
        }

        @media print {
            body * {
                visibility: hidden !important;
            }

            #qrKegiatanPrintArea,
            #qrKegiatanPrintArea * {
                visibility: visible !important;
            }

            #qrKegiatanPrintArea {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                max-width: none;
                padding: 24px;
                border-radius: 0;
                box-shadow: none;
            }

            .qr-no-print,
            .modal-backdrop {
                display: none !important;
            }
        }
    </style>

    <script>
        window.copyToClipboard = function(text) {
            navigator.clipboard.writeText(text)
                .then(() => {
                    if (window.alertify) {
                        alertify.success('URL berhasil dicopy!');
                    } else {
                        alert('URL berhasil dicopy!');
                    }
                })
                .catch(err => {
                    console.error('Gagal menyalin:', err);

                    if (window.alertify) {
                        alertify.error('Gagal menyalin URL');
                    } else {
                        alert('Gagal menyalin URL');
                    }
                });
        };

        window.loadQrKegiatanLibrary = function() {
            if (typeof window.QRCode !== 'undefined') {
                return Promise.resolve();
            }

            if (window.__qrKegiatanLibraryPromise) {
                return window.__qrKegiatanLibraryPromise;
            }

            window.__qrKegiatanLibraryPromise = new Promise(function(resolve, reject) {
                var script = document.createElement('script');
                script.src = @js(asset('assets/js/qrcode.min.js') . '?v=1.0.0');
                script.async = true;
                script.setAttribute('data-qr-kegiatan-library', '1');
                script.onload = function() {
                    if (typeof window.QRCode === 'undefined') {
                        reject(new Error('Pustaka QR tidak tersedia setelah dimuat.'));
                        return;
                    }
                    resolve();
                };
                script.onerror = function() {
                    reject(new Error('Gagal memuat pustaka QR.'));
                };
                document.head.appendChild(script);
            }).catch(function(error) {
                window.__qrKegiatanLibraryPromise = null;
                throw error;
            });

            return window.__qrKegiatanLibraryPromise;
        };

        window.renderKegiatanQr = function(url) {
            if (!url) {
                return;
            }

            window.__qrKegiatanUrl = url;

            var setMessage = function(message, className) {
                ['qr-kegiatan-preview', 'qr-kegiatan-large'].forEach(function(id) {
                    var el = document.getElementById(id);
                    if (el) {
                        el.innerHTML = '<div class="' + className + ' p-3">' + message + '</div>';
                    }
                });
            };

            var renderInto = function(id, size) {
                var el = document.getElementById(id);
                if (!el) {
                    return;
                }

                el.innerHTML = '';

                try {
                    new window.QRCode(el, {
                        text: url,
                        width: size,
                        height: size,
                        colorDark: '#000000',
                        colorLight: '#ffffff',
                        correctLevel: window.QRCode.CorrectLevel.M
                    });
                } catch (error) {
                    console.error('Gagal membuat QR kegiatan:', error);
                    el.innerHTML = '<div class="text-danger small p-3">QR gagal dibuat. Silakan muat ulang halaman.</div>';
                }
            };

            var renderAll = function() {
                renderInto('qr-kegiatan-preview', 200);
                renderInto('qr-kegiatan-large', 340);
            };

            if (typeof window.QRCode !== 'undefined') {
                renderAll();
                return;
            }

            setMessage('Memuat pustaka QR...', 'text-muted small');
            window.loadQrKegiatanLibrary()
                .then(renderAll)
                .catch(function(error) {
                    console.error('Gagal memuat pustaka QR kegiatan:', error);
                    setMessage('Pustaka QR belum termuat. Muat ulang halaman.', 'text-danger small');
                });
        };

        window.openQrKegiatanFullscreen = function() {
            var overlay = document.getElementById('qrKegiatanFullscreen');
            if (!overlay) {
                return;
            }

            overlay.classList.remove('d-none');

            if (window.__qrKegiatanUrl) {
                window.renderKegiatanQr(window.__qrKegiatanUrl);
            }
        };

        window.closeQrKegiatanFullscreen = function() {
            var overlay = document.getElementById('qrKegiatanFullscreen');
            if (overlay) {
                overlay.classList.add('d-none');
            }
        };

        window.printQrKegiatan = function() {
            var overlay = document.getElementById('qrKegiatanFullscreen');
            if (!overlay) {
                return;
            }

            if (overlay.classList.contains('d-none')) {
                window.openQrKegiatanFullscreen();
            }

            setTimeout(function() {
                window.print();
            }, 150);
        };

        if (!window.__qrKegiatanListenersReady) {
            window.__qrKegiatanListenersReady = true;

            window.addEventListener('qr-kegiatan-render', function(event) {
                var detail = event.detail || {};
                var url = detail.url || (Array.isArray(detail) && detail[0] ? detail[0].url : null);

                if (url) {
                    window.renderKegiatanQr(url);
                }
            });

            window.addEventListener('hidden.bs.modal', function(event) {
                if (event.target && event.target.id === 'ModalDetailKegiatan') {
                    window.closeQrKegiatanFullscreen();
                }
            });
        }
    </script>
</div>
