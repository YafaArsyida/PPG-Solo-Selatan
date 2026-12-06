<div wire:ignore.self class="modal fade" id="ModalImportKartu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            {{-- HEADER --}}
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm flex-shrink-0">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                            <i class="ri-bank-card-line fs-18"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">
                            Import Kartu Generus
                        </h5>
                        <small class="text-muted">
                            Perbarui nomor kartu RFID generus menggunakan dokumen Excel.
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

                {{-- IDENTITAS --}}
                <div class="text-center mb-4">
                    <div class="avatar-lg mx-auto mb-3">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle fs-24">
                            <i class="ri-bank-card-line"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-2">
                        Pembaruan Kartu Generus
                    </h5>
                    <p class="text-muted small mb-0">
                        Download template data generus, isi nomor kartu RFID, lalu upload kembali
                        untuk memperbarui data.
                    </p>
                </div>

                <div class="row g-3">
                    {{-- PETUNJUK --}}
                    <div class="col-lg-5">
                        <div class="border rounded-4 p-3 h-100">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div class="avatar-xs">
                                    <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                        <i class="ri-list-check-2"></i>
                                    </div>
                                </div>
                                <h6 class="fw-semibold mb-0">Langkah Pembaruan</h6>
                            </div>

                            <div class="d-flex flex-column gap-3">
                                <div class="d-flex">
                                    <span class="badge bg-primary rounded-pill me-3">1</span>
                                    <div>Download template data generus.</div>
                                </div>
                                <div class="d-flex">
                                    <span class="badge bg-primary rounded-pill me-3">2</span>
                                    <div>
                                        Isi atau perbarui kolom <strong>nomor_kartu</strong>.
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <span class="badge bg-primary rounded-pill me-3">3</span>
                                    <div>
                                        Jangan mengubah <strong>ms_generus_id</strong>.
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <span class="badge bg-primary rounded-pill me-3">4</span>
                                    <div>Upload kembali file Excel.</div>
                                </div>
                                <div class="d-flex">
                                    <span class="badge bg-primary rounded-pill me-3">5</span>
                                    <div>Periksa perubahan sebelum disimpan.</div>
                                </div>
                            </div>

                            <div class="border-top my-3"></div>

                            <div class="d-grid">
                                <button type="button" class="btn btn-success rounded-pill px-3"
                                    wire:click="exportKartuGenerus" wire:loading.attr="disabled"
                                    wire:target="exportKartuGenerus">
                                    <span wire:loading.remove wire:target="exportKartuGenerus">
                                        <i class="ri-file-excel-2-line me-1"></i>
                                        Download Template
                                    </span>
                                    <span wire:loading wire:target="exportKartuGenerus">
                                        <span class="spinner-border spinner-border-sm me-1" role="status"
                                            aria-hidden="true"></span>
                                        Menyiapkan...
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- UPLOAD --}}
                    <div class="col-lg-7">
                        <div class="border rounded-4 p-3 h-100">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div class="avatar-xs">
                                    <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                        <i class="ri-upload-2-line"></i>
                                    </div>
                                </div>
                                <h6 class="fw-semibold mb-0">Upload Dokumen Pembaruan</h6>
                            </div>

                            <label class="form-label fw-semibold">
                                File Excel <span class="text-danger">*</span>
                            </label>
                            <input type="file" wire:model="file_import" id="file_import" class="form-control">
                            @error('file_import')
                                <span class="text-danger small">{{ $message }}</span>
                            @enderror
                            <div class="form-text">
                                Format yang didukung: .xlsx, .xls
                            </div>
                            <div wire:loading wire:target="file_import" class="mt-2 text-primary">
                                <div class="spinner-border spinner-border-sm me-1"></div>
                                Membaca file Excel...
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PREVIEW --}}
                <div class="border rounded-4 p-3 mt-3">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="avatar-xs">
                            <div class="avatar-title bg-info-subtle text-info rounded-circle">
                                <i class="ri-table-line"></i>
                            </div>
                        </div>
                        <h6 class="fw-semibold mb-0">Preview Perubahan</h6>
                        @if(!empty($newGenerusList))
                            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill ms-auto">
                                {{ count($newGenerusList) }} Data
                            </span>
                        @endif
                    </div>

                    <div class="table-responsive border rounded-3">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="text-uppercase fw-semibold">
                                    <th>ID</th>
                                    <th>Nama Generus</th>
                                    <th>Nomor Kartu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if(!empty($newGenerusList))
                                    @foreach($newGenerusList as $row)
                                        <tr>
                                            <td>{{ $row['ms_generus_id'] ?? '-' }}</td>
                                            <td>{{ $row['nama_generus'] ?? '-' }}</td>
                                            <td>{{ $row['nomor_kartu'] ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr>
                                        <td colspan="3" class="text-center py-5">
                                            <div class="d-flex flex-column align-items-center">
                                                <div class="avatar-md mb-3">
                                                    <div class="avatar-title bg-light text-muted rounded-circle fs-24">
                                                        <i class="ri-inbox-2-line"></i>
                                                    </div>
                                                </div>
                                                <h6 class="fw-semibold mb-1">Belum Ada Data Import</h6>
                                                <p class="text-muted mb-0 fs-13">
                                                    Upload file Excel untuk menampilkan preview perubahan.
                                                </p>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            {{-- FOOTER --}}
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                    <i class="ri-close-line me-1"></i>
                    Tutup
                </button>
                <button type="button" class="btn btn-primary rounded-pill px-4" wire:click="saveChanges"
                    wire:loading.attr="disabled" wire:target="saveChanges">
                    <span wire:loading.remove wire:target="saveChanges">
                        <i class="ri-save-3-line me-1"></i>
                        Simpan Perubahan
                    </span>
                    <span wire:loading wire:target="saveChanges">
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        Menyimpan...
                    </span>
                </button>
            </div>

        </div>
    </div>
</div>
