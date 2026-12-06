<div wire:ignore.self class="modal fade" id="ModalDetailGenerus" tabindex="-1" aria-labelledby="ModalDetailGenerusLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            {{-- HEADER --}}
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm flex-shrink-0">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                            <i class="ri-user-3-line fs-18"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1" id="ModalDetailGenerusLabel">
                            Detail Generus
                        </h5>
                        <small class="text-muted">
                            Informasi lengkap data generasi penerus.
                        </small>
                    </div>
                </div>

                <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto"
                    data-bs-dismiss="modal" aria-label="Tutup">
                    <i class="ri-close-line fs-18"></i>
                </button>
            </div>

            {{-- BODY --}}
            <div class="modal-body p-4">

                {{-- LOADING --}}
                <div wire:loading.flex wire:target="GenerusDetail"
                    class="flex-column align-items-center justify-content-center text-center py-5">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <div class="text-muted fs-13 mt-2">
                        Memuat data...
                    </div>
                </div>

                @if ($generus)

                    {{-- IDENTITAS GENERUS --}}
                    <div class="text-center mb-4">
                        <div class="avatar-lg mx-auto mb-3">
                            <div class="avatar-title bg-primary text-white rounded-circle fs-24 fw-bold">
                                {{ strtoupper(substr($generus->nama_generus, 0, 1)) }}
                            </div>
                        </div>

                        <h5 class="fw-bold mb-2">
                            {{ $generus->nama_generus }}
                        </h5>

                        <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                            <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">
                                <i class="ri-team-line me-1"></i>
                                {{ $generus->ms_kelompok->nama_kelompok ?? '-' }}
                            </span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
                                <i class="ri-government-line me-1"></i>
                                {{ $generus->ms_kelompok->ms_desa->nama_desa ?? '-' }}
                            </span>
                        </div>
                    </div>

                    {{-- DATA PRIBADI --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                    <i class="ri-user-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Data Pribadi</h6>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="text-muted small mb-1">Jenis Kelamin</div>
                                <div class="fw-medium text-dark">
                                    {{ ucfirst($generus->jenis_kelamin ?? '-') }}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="text-muted small mb-1">Nomor Telepon</div>
                                <div class="fw-medium text-dark">
                                    <i class="ri-smartphone-line text-muted me-1"></i>
                                    {{ $generus->nomor_telepon ?? '-' }}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="text-muted small mb-1">Tempat Lahir</div>
                                <div class="fw-medium text-dark text-break">
                                    {{ $generus->tempat_lahir ?? '-' }}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="text-muted small mb-1">Tanggal Lahir</div>
                                <div class="fw-medium text-dark">
                                    @if($generus->tanggal_lahir)
                                        {{ \Carbon\Carbon::parse($generus->tanggal_lahir)->format('d M Y') }}
                                        <span class="text-muted fw-normal">
                                            ({{ \Carbon\Carbon::parse($generus->tanggal_lahir)->age }} Tahun)
                                        </span>
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ALAMAT --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-danger-subtle text-danger rounded-circle">
                                    <i class="ri-map-pin-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Alamat</h6>
                        </div>

                        <div class="fw-medium text-dark lh-lg">
                            {{ $generus->alamat ?: '-' }}
                        </div>
                    </div>

                    {{-- DESKRIPSI --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                                    <i class="ri-file-text-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Deskripsi</h6>
                        </div>

                        <div class="fw-medium text-dark lh-lg">
                            {{ $generus->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}
                        </div>
                    </div>

                    {{-- INFORMASI PEMBARUAN --}}
                    <div class="border rounded-4 p-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-info-subtle text-info rounded-circle">
                                    <i class="ri-history-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Informasi Pembaruan</h6>
                        </div>

                        <div class="text-muted small mb-1">
                            Terakhir diperbarui
                        </div>
                        <div class="fw-medium text-dark">
                            <i class="ri-time-line text-muted me-1"></i>
                            {{ $generus->updated_at?->translatedFormat('d F Y, H:i') ?? '-' }}
                        </div>
                    </div>

                @else

                    {{-- EMPTY STATE --}}
                    <div class="text-center py-5 px-3">
                        <div class="avatar-md mx-auto mb-3">
                            <div class="avatar-title bg-light text-muted rounded-circle fs-24">
                                <i class="ri-user-search-line"></i>
                            </div>
                        </div>

                        <h5 class="fw-semibold mb-1">
                            Data Generus Tidak Ditemukan
                        </h5>

                        <p class="text-muted small mb-0">
                            Generus yang dipilih tidak tersedia atau telah dihapus.
                        </p>
                    </div>

                @endif

            </div>

            {{-- FOOTER --}}
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                    <i class="ri-close-line me-1"></i>
                    Tutup
                </button>
            </div>

        </div>
    </div>
</div>
