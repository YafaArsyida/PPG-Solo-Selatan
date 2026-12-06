<div wire:ignore.self class="modal fade" id="ModalImportGenerus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            {{-- HEADER --}}
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm flex-shrink-0">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                            <i class="ri-database-2-line fs-18"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">
                            Import Data Generus
                        </h5>
                        <small class="text-muted">
                            Upload file Excel untuk menambahkan data generus secara massal.
                        </small>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 ms-auto">
                    <a href="{{ url('storage/template_import_excel/template_import_generus.xlsx') }}"
                        class="btn btn-soft-primary btn-sm rounded-pill px-3" download>
                        <i class="ri-file-excel-2-line me-1"></i>
                        Download Template
                    </a>
                    <button type="button" class="btn btn-light btn-icon rounded-circle" data-bs-dismiss="modal"
                        aria-label="Tutup">
                        <i class="ri-close-line fs-18"></i>
                    </button>
                </div>
            </div>

            <form wire:submit.prevent="importGenerus" class="d-flex flex-column overflow-hidden">
                {{-- BODY --}}
                <div class="modal-body p-4">

                    {{-- IDENTITAS --}}
                    <div class="text-center mb-4">
                        <div class="avatar-lg mx-auto mb-3">
                            <div class="avatar-title bg-success-subtle text-success rounded-circle fs-24">
                                <i class="ri-file-excel-2-line"></i>
                            </div>
                        </div>
                        <h5 class="fw-bold mb-2">
                            Import Dokumen Excel
                        </h5>
                        <p class="text-muted small mb-0">
                            Pastikan format file sesuai template yang telah disediakan.
                        </p>
                    </div>

                    {{-- FORM --}}
                    <div class="row g-3">
                        {{-- Upload File --}}
                        <div class="col-lg-6">
                            <div class="border rounded-4 p-3 h-100">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <div class="avatar-xs">
                                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                            <i class="ri-upload-2-line"></i>
                                        </div>
                                    </div>
                                    <h6 class="fw-semibold mb-0">Upload File</h6>
                                </div>

                                <label for="file_import" class="form-label fw-semibold">
                                    File Excel <span class="text-danger">*</span>
                                </label>
                                <input type="file" wire:model="file_import" id="file_import" class="form-control">
                                <div wire:loading wire:target="file_import" class="form-text text-primary">
                                    <span class="spinner-border spinner-border-sm me-1" role="status"
                                        aria-hidden="true"></span>
                                    Membaca file Excel...
                                </div>
                                <div class="form-text">
                                    Format file yang didukung: .xlsx
                                </div>
                                @error('file_import')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>

                        {{-- Kelompok --}}
                        <div class="col-lg-6">
                            <div class="border rounded-4 p-3 h-100">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <div class="avatar-xs">
                                        <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                            <i class="ri-team-line"></i>
                                        </div>
                                    </div>
                                    <h6 class="fw-semibold mb-0">Penempatan</h6>
                                </div>

                                <label for="ms_kelompok_id" class="form-label fw-semibold">
                                    Penempatan Kelompok <span class="text-danger">*</span>
                                </label>
                                <select id="ms_kelompok_id" wire:model="ms_kelompok_id" class="form-select">
                                    <option value="">Pilih Kelompok</option>
                                    @foreach ($select_kelompok as $item)
                                        <option value="{{ $item->ms_kelompok_id }}">{{ $item->nama_kelompok }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">
                                    Semua data generus akan ditempatkan ke kelompok ini.
                                </div>
                                @error('ms_kelompok_id')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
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
                            <h6 class="fw-semibold mb-0">Preview Data Import</h6>
                            @if(!empty($newGenerusList) && is_array($newGenerusList))
                                <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill ms-auto">
                                    {{ count($newGenerusList) }} Data Ditemukan
                                </span>
                            @endif
                        </div>

                        <div class="table-responsive border rounded-3">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-uppercase fw-semibold">
                                        <th width="60">No</th>
                                        <th>Nama Generus</th>
                                        <th>No. Telepon</th>
                                        <th>Tempat Lahir</th>
                                        <th>Tanggal Lahir</th>
                                        <th>Jenis Kelamin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if(!empty($newGenerusList) && is_array($newGenerusList))
                                        @foreach($newGenerusList as $index => $generus)
                                            <tr>
                                                <td class="fw-semibold">{{ $index + 1 }}</td>
                                                <td>
                                                    <div class="fw-medium">{{ $generus['nama_generus'] ?? '-' }}</div>
                                                </td>
                                                <td>{{ $generus['nomor_telepon'] ?? '-' }}</td>
                                                <td>{{ $generus['tempat_lahir'] ?? '-' }}</td>
                                                <td>{{ $generus['tanggal_lahir'] ?? '-' }}</td>
                                                <td>
                                                    @if(($generus['jenis_kelamin'] ?? '') == 'laki-laki')
                                                        <span class="badge bg-primary-subtle text-primary">Laki-laki</span>
                                                    @elseif(($generus['jenis_kelamin'] ?? '') == 'perempuan')
                                                        <span class="badge bg-danger-subtle text-danger">Perempuan</span>
                                                    @else
                                                        <span class="badge bg-light text-muted">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="6" class="text-center py-5">
                                                <div class="d-flex flex-column align-items-center">
                                                    <div class="avatar-md mb-3">
                                                        <div class="avatar-title bg-light text-muted rounded-circle fs-24">
                                                            <i class="ri-inbox-2-line"></i>
                                                        </div>
                                                    </div>
                                                    <h6 class="fw-semibold mb-1">Belum Ada Data Import</h6>
                                                    <p class="text-muted mb-0 fs-13">
                                                        Upload file Excel untuk menampilkan preview data generus.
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
                    <button type="submit" class="btn btn-primary rounded-pill px-4" wire:loading.attr="disabled"
                        wire:target="importGenerus">
                        <span wire:loading.remove wire:target="importGenerus">
                            <i class="ri-upload-2-line me-1"></i>
                            Import Generus
                        </span>
                        <span wire:loading wire:target="importGenerus">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            Mengimpor...
                        </span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
