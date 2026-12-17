<div>
    <div wire:ignore.self class="modal fade" id="ModalKonfirmasiResetAkunGenerus" tabindex="-1"
        aria-labelledby="ModalKonfirmasiResetAkunGenerusLabel" aria-hidden="true"
        data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                @if(empty($credentials))
                <div class="modal-header border-0 pb-0">
                    <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto"
                        data-bs-dismiss="modal" aria-label="Tutup" wire:click="cancelResetPassword">
                        <i class="ri-close-line fs-18"></i>
                    </button>
                </div>
                <div class="modal-body text-center px-5 py-4">
                    <div class="mb-4">
                        <div class="avatar-xl mx-auto">
                            <div class="avatar-title bg-warning-subtle text-warning rounded-circle shadow-sm">
                                <i class="ri-lock-password-line fs-1"></i>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <span class="badge bg-warning-subtle text-warning px-3 py-2 rounded-pill mb-3">
                            Konfirmasi Reset Password
                        </span>
                        <h3 class="fw-bold mb-2" id="ModalKonfirmasiResetAkunGenerusLabel">
                            Reset Password Akun Generus?
                        </h3>
                        <p class="text-muted mb-0 lh-lg px-lg-4">
                            Password untuk <span class="fw-semibold text-dark">{{ $resetTargetName ?: 'Generus ini' }}</span>
                            akan diganti dengan password acak baru. Username dan data Generus tidak berubah.
                        </p>
                    </div>
                    <div class="alert alert-warning border-0 rounded-4 text-start d-flex align-items-start mb-4">
                        <div class="me-3 fs-3"><i class="ri-error-warning-line"></i></div>
                        <div>
                            <div class="fw-semibold mb-1">Perhatian</div>
                            <small class="text-muted">
                                Generus perlu menggunakan password baru untuk login. Password baru hanya
                                ditampilkan setelah proses reset berhasil.
                            </small>
                        </div>
                    </div>
                    <div class="hstack gap-2 justify-content-center flex-wrap">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal"
                            wire:click="cancelResetPassword">
                            <i class="ri-close-line me-1"></i>Batal
                        </button>
                        <button type="button" class="btn btn-danger rounded-pill px-4"
                            wire:click="confirmResetPassword" wire:loading.attr="disabled"
                            wire:target="confirmResetPassword" @if(!$resetTargetId) disabled @endif>
                            <span wire:loading.remove wire:target="confirmResetPassword">
                                <i class="ri-refresh-line me-1"></i>Ya, Reset Password
                            </span>
                            <span wire:loading wire:target="confirmResetPassword">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memproses...
                            </span>
                        </button>
                    </div>
                </div>
                @else
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm flex-shrink-0">
                            <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                                <i class="ri-key-2-line fs-18"></i>
                            </div>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0">Password Berhasil Direset</h5>
                            <small class="text-muted">Kredensial hanya tersedia pada proses ini</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto"
                        data-bs-dismiss="modal" aria-label="Tutup" wire:click="closeModal">
                        <i class="ri-close-line fs-18"></i>
                    </button>
                </div>
                <div class="modal-body px-4 pb-3">
                    <div class="alert alert-warning border-0 rounded-4 d-flex align-items-start mb-3">
                        <div class="me-3 fs-3"><i class="ri-error-warning-line"></i></div>
                        <div>
                            <div class="fw-semibold mb-1">Password hanya ditampilkan sekali</div>
                            <small class="text-muted">Salin atau unduh kredensial sebelum menutup jendela.</small>
                        </div>
                    </div>
                    <div class="table-responsive border rounded-3">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="text-uppercase fw-semibold">
                                    <th>Nama Generus</th>
                                    <th>Username</th>
                                    <th>Password Baru</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($credentials as $credential)
                                <tr>
                                    <td class="fw-semibold">{{ $credential['nama_generus'] ?? '-' }}</td>
                                    <td><code class="font-monospace">{{ $credential['username'] ?? '-' }}</code></td>
                                    <td><code class="font-monospace text-danger fw-bold">{{ $credential['password'] ?? '-' }}</code></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal"
                        wire:click="closeModal">
                        <i class="ri-close-line me-1"></i>Tutup
                    </button>
                    <button type="button" class="btn btn-success rounded-pill px-4"
                        wire:click="exportCredentials" wire:loading.attr="disabled" wire:target="exportCredentials">
                        <span wire:loading.remove wire:target="exportCredentials">
                            <i class="ri-file-excel-2-line me-1"></i>Export Excel
                        </span>
                        <span wire:loading wire:target="exportCredentials">
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyiapkan...
                        </span>
                    </button>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
