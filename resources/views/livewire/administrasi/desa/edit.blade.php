<div wire:ignore.self class="modal fade" id="ModalEditDesa" tabindex="-1" aria-labelledby="ModalEditDesaLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">

            {{-- HEADER --}}
            <div class="modal-header border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm flex-shrink-0">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                            <i class="ri-edit-2-line fs-18"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1" id="ModalEditDesaLabel">
                            Edit Data Desa
                        </h5>
                        <small class="text-muted">
                            Perbarui informasi desa dan masjid pembina.
                        </small>
                    </div>
                </div>

                <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto"
                    data-bs-dismiss="modal" aria-label="Tutup">
                    <i class="ri-close-line fs-18"></i>
                </button>
            </div>

            <form wire:submit.prevent="update" class="d-flex flex-column overflow-hidden">
                {{-- BODY --}}
                <div class="modal-body p-4">

                    {{-- INFORMASI UTAMA --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                    <i class="ri-information-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Informasi Utama</h6>
                        </div>

                        <div class="row g-3">
                            {{-- Nama Desa --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold">
                                    Nama Desa <span class="text-danger">*</span>
                                </label>
                                <input type="text" wire:model.defer="nama_desa" class="form-control"
                                    placeholder="Contoh : Desa Gemolong">
                                @error('nama_desa')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- Nama Masjid --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold">
                                    Nama Masjid <span class="text-danger">*</span>
                                </label>
                                <input type="text" wire:model.defer="nama_masjid" class="form-control"
                                    placeholder="Contoh : Masjid Al-Hikmah">
                                @error('nama_masjid')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- LOKASI --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-danger-subtle text-danger rounded-circle">
                                    <i class="ri-map-pin-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Lokasi Desa</h6>
                        </div>

                        <div class="row g-3">
                            {{-- Alamat --}}
                            <div class="col-12">
                                <label class="form-label fw-semibold">Alamat</label>
                                <textarea wire:model.defer="alamat" class="form-control" rows="3"
                                    placeholder="Masukkan alamat lengkap desa"></textarea>
                                @error('alamat')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- Google Maps --}}
                            <div class="col-12">
                                <label class="form-label fw-semibold">Tautan Google Maps</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="ri-map-pin-line text-danger"></i>
                                    </span>
                                    <input type="text" wire:model.defer="peta" class="form-control"
                                        placeholder="https://maps.google.com/...">
                                </div>
                                <div class="form-text">Tambahkan tautan lokasi Google Maps jika tersedia</div>
                                @error('peta')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- DESKRIPSI --}}
                    <div class="border rounded-4 p-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                    <i class="ri-file-text-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Deskripsi Tambahan</h6>
                        </div>

                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea wire:model.defer="deskripsi" class="form-control" rows="4"
                            placeholder="Tambahkan catatan atau informasi tambahan terkait desa"></textarea>
                        @error('deskripsi')
                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                        @enderror
                    </div>

                </div>

                {{-- FOOTER --}}
                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                        <i class="ri-close-line me-1"></i>
                        Tutup
                    </button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" wire:loading.attr="disabled"
                        wire:target="update">
                        <span wire:loading.remove wire:target="update">
                            <i class="ri-save-3-line me-1"></i>
                            Perbarui Data
                        </span>
                        <span wire:loading wire:target="update">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            Memperbarui...
                        </span>
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
