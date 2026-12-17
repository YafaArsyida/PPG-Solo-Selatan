<div>
    <div wire:ignore.self class="modal fade" id="ModalKredensialGenerus" tabindex="-1"
        aria-labelledby="ModalKredensialGenerusLabel" aria-hidden="true" data-bs-backdrop="static"
        data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-0 pb-0">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm flex-shrink-0">
                            <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                                <i class="ri-key-2-line fs-18"></i>
                            </div>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0" id="ModalKredensialGenerusLabel">Kredensial Akun Generus</h5>
                            <small class="text-muted">{{ $credentialLabel }}</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-light btn-icon rounded-circle" data-bs-dismiss="modal"
                        aria-label="Tutup" wire:click="closeCredentials">
                        <i class="ri-close-line fs-18"></i>
                    </button>
                </div>

                <div class="modal-body px-4 pb-3">
                    <div wire:loading.flex wire:target="generateAllMissing,generateFiltered,generateForGenerus"
                        class="flex-column align-items-center justify-content-center py-5">
                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                        <div class="text-muted fs-13 mt-2">Menyiapkan akun dan kredensial...</div>
                    </div>

                    @if(count($credentials))
                    <div wire:loading.remove wire:target="generateAllMissing,generateFiltered,generateForGenerus">
                        <div class="alert alert-warning border-0 rounded-4 d-flex align-items-start mb-3">
                            <div class="me-3 fs-3"><i class="ri-error-warning-line"></i></div>
                            <div>
                                <div class="fw-semibold mb-1">Password hanya ditampilkan sekali</div>
                                <small class="text-muted">
                                    Salin atau unduh kredensial ini sebelum menutup jendela. Sistem tidak menyimpan
                                    password dalam bentuk plaintext dan tidak dapat menampilkannya kembali.
                                </small>
                            </div>
                        </div>

                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-uppercase fw-semibold">
                                        <th width="60" class="text-center">No</th>
                                        <th>Nama Generus</th>
                                        <th>Username</th>
                                        <th>Password</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($credentials as $index => $credential)
                                    <tr>
                                        <td class="text-center text-muted fw-semibold">{{ $index + 1 }}</td>
                                        <td class="fw-semibold">{{ $credential['nama_generus'] ?? '-' }}</td>
                                        <td><code class="font-monospace">{{ $credential['username'] ?? '-' }}</code></td>
                                        <td><code class="font-monospace text-danger fw-bold">{{ $credential['password'] ?? '-' }}</code></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @else
                    <div wire:loading.remove wire:target="generateAllMissing,generateFiltered,generateForGenerus"
                        class="text-center text-muted py-5">
                        <i class="ri-information-line fs-2 d-block mb-2"></i>
                        Tidak ada kredensial baru untuk ditampilkan.
                    </div>
                    @endif
                </div>

                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal"
                        wire:click="closeCredentials">
                        <i class="ri-close-line me-1"></i>Tutup
                    </button>
                    <button type="button" class="btn btn-success rounded-pill px-4"
                        wire:click="exportCredentials" wire:loading.attr="disabled"
                        wire:target="exportCredentials" @if(empty($credentials)) disabled @endif>
                        <span wire:loading.remove wire:target="exportCredentials">
                            <i class="ri-file-excel-2-line me-1"></i>Export Excel
                        </span>
                        <span wire:loading wire:target="exportCredentials">
                            <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyiapkan...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
