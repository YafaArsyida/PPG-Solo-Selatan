<div wire:ignore.self class="modal fade" id="ModalDetailDesa" tabindex="-1"
    aria-labelledby="ModalDetailDesaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            {{-- HEADER --}}
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm flex-shrink-0">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                            <i class="ri-community-line fs-18"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1" id="ModalDetailDesaLabel">
                            Detail Desa
                        </h5>
                        <small class="text-muted">
                            Informasi lengkap desa dan kelompok binaan.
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
                <div wire:loading.flex wire:target="detailDesa"
                    class="flex-column align-items-center justify-content-center text-center py-5">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <div class="text-muted fs-13 mt-2">
                        Memuat data...
                    </div>
                </div>

                @if ($desa)

                    {{-- IDENTITAS DESA --}}
                    <div class="text-center mb-4">
                        <div class="avatar-lg mx-auto mb-3">
                            <div class="avatar-title bg-primary-subtle text-primary rounded-circle fs-24">
                                <i class="ri-community-line"></i>
                            </div>
                        </div>

                        <h5 class="fw-bold mb-2">
                            {{ $desa->nama_desa }}
                        </h5>

                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
                            Desa Binaan
                        </span>
                    </div>

                    {{-- INFORMASI DESA --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                    <i class="ri-information-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Informasi Desa</h6>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="text-muted small mb-1">Nama Desa</div>
                                <div class="fw-medium text-dark text-break">
                                    {{ $desa->nama_desa ?: '-' }}
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="text-muted small mb-1">Masjid / Lembaga Binaan</div>
                                <div class="fw-medium text-dark text-break">
                                    <i class="ri-building-2-line text-muted me-1"></i>
                                    {{ $desa->nama_masjid ?: '-' }}
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="text-muted small mb-1">Deskripsi</div>
                                <div class="fw-medium text-dark lh-lg">
                                    {{ $desa->deskripsi ?: '-' }}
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
                            <h6 class="fw-semibold mb-0">Lokasi dan Alamat</h6>
                        </div>

                        <div class="mb-3">
                            <div class="text-muted small mb-1">Alamat Desa</div>
                            <div class="fw-medium text-dark lh-lg">
                                {{ $desa->alamat ?: '-' }}
                            </div>
                        </div>

                        <div>
                            <div class="text-muted small mb-2">Lokasi Google Maps</div>

                            @if ($desa->peta)
                                <a href="{{ $desa->peta }}" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-sm btn-soft-danger rounded-pill px-3">
                                    <i class="ri-map-2-line me-1"></i>
                                    Lihat Lokasi
                                    <i class="ri-external-link-line ms-1"></i>
                                </a>
                            @else
                                <span class="text-muted">Belum tersedia</span>
                            @endif
                        </div>
                    </div>

                    {{-- DATA KELOMPOK --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                    <i class="ri-group-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Data Kelompok Binaan</h6>
                        </div>

                        <div class="bg-light rounded-4 p-3">
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <div>
                                    <div class="text-muted small mb-1">
                                        Total Kelompok
                                    </div>
                                    <h4 class="fw-bold text-success mb-0">
                                        {{ number_format($desa->ms_kelompok_count ?? 0, 0, ',', '.') }}
                                    </h4>
                                </div>

                                <div class="avatar-md">
                                    <div class="avatar-title bg-success-subtle text-success rounded-circle fs-24">
                                        <i class="ri-team-line"></i>
                                    </div>
                                </div>
                            </div>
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
                            {{ $desa->updated_at?->translatedFormat('d F Y, H:i') ?? '-' }}
                        </div>
                    </div>

                @else

                    {{-- EMPTY STATE --}}
                    <div class="text-center py-5 px-3">
                        <div class="avatar-md mx-auto mb-3">
                            <div class="avatar-title bg-light text-muted rounded-circle fs-24">
                                <i class="ri-community-line"></i>
                            </div>
                        </div>

                        <h5 class="fw-semibold mb-1">
                            Data Desa Tidak Ditemukan
                        </h5>

                        <p class="text-muted small mb-0">
                            Desa yang dipilih tidak tersedia atau telah dihapus.
                        </p>
                    </div>

                @endif

            </div>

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
</div>