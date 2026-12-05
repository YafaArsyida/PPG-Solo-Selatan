
<div wire:ignore.self class="modal fade" id="ModalDetailKegiatan" tabindex="-1"
    aria-labelledby="ModalDetailKegiatanLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            {{-- HEADER --}}
            <div class="modal-header border-0 px-4 pt-4 pb-2">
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
                <div class="modal-body">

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
        }
    </script>
</div>
