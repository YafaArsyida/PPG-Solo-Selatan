<div>
    <div wire:ignore.self class="modal fade" id="ModalInfoAkunGenerus" tabindex="-1"
        aria-labelledby="ModalInfoAkunGenerusLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm flex-shrink-0">
                            <div class="avatar-title bg-info-subtle text-info rounded-circle">
                                <i class="ri-account-circle-line fs-18"></i>
                            </div>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0" id="ModalInfoAkunGenerusLabel">Informasi Akun Generus</h5>
                            <small class="text-muted">Detail akun tanpa menampilkan password</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto"
                        data-bs-dismiss="modal" aria-label="Tutup">
                        <i class="ri-close-line fs-18"></i>
                    </button>
                </div>
                <div class="modal-body px-4 pb-4">
                    <dl class="row mb-0 gy-3">
                        <dt class="col-sm-4 text-muted fw-medium">Nama Generus</dt>
                        <dd class="col-sm-8 fw-semibold mb-0">{{ $infoAkun['nama_generus'] ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted fw-medium">Kelompok</dt>
                        <dd class="col-sm-8 mb-0">{{ $infoAkun['kelompok'] ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted fw-medium">Desa</dt>
                        <dd class="col-sm-8 mb-0">{{ $infoAkun['desa'] ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted fw-medium">Username</dt>
                        <dd class="col-sm-8 mb-0"><code class="font-monospace">{{ $infoAkun['username'] ?? '-' }}</code></dd>

                        <dt class="col-sm-4 text-muted fw-medium">Peran</dt>
                        <dd class="col-sm-8 mb-0">
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
                                {{ $infoAkun['peran'] ?? '-' }}
                            </span>
                        </dd>

                        <dt class="col-sm-4 text-muted fw-medium">Status Akun</dt>
                        <dd class="col-sm-8 mb-0">
                            <span class="badge {{ ($infoAkun['status_akun'] ?? '') === 'Aktif' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill px-3 py-2">
                                {{ $infoAkun['status_akun'] ?? '-' }}
                            </span>
                        </dd>

                        <dt class="col-sm-4 text-muted fw-medium">Dibuat Pada</dt>
                        <dd class="col-sm-8 mb-0">{{ $infoAkun['dibuat_pada'] ?? '-' }}</dd>
                    </dl>

                    <div class="alert alert-light border rounded-4 mb-0 mt-4">
                        <div class="d-flex align-items-start gap-2">
                            <i class="ri-information-line text-primary fs-18"></i>
                            <small class="text-muted">
                                Password tidak dapat ditampilkan kembali. Gunakan tombol Reset Password
                                bila Generus lupa password.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
