<div wire:ignore.self class="modal fade" id="ModalEditKelompok" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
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
                        <h5 class="fw-bold mb-1">
                            Edit Data Kelompok
                        </h5>
                        <small class="text-muted">
                            Perbarui informasi kelompok generus.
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
                            {{-- Desa --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold">
                                    Desa <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" wire:model.defer="ms_desa_id" @disabled(auth()->user()->isKelompokOnly())>
                                    <option value="">Pilih Desa</option>
                                    @foreach($listDesa as $desa)
                                        <option value="{{ $desa->ms_desa_id }}">{{ $desa->nama_desa }}</option>
                                    @endforeach
                                </select>
                                @error('ms_desa_id')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- Nama Kelompok --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold">
                                    Nama Kelompok <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" wire:model.defer="nama_kelompok"
                                    placeholder="Masukkan nama kelompok">
                                @error('nama_kelompok')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- Nama Masjid --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold">Nama Masjid</label>
                                <input type="text" class="form-control" wire:model.defer="nama_masjid"
                                    placeholder="Masukkan nama masjid">
                                @error('nama_masjid')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- Alamat --}}
                            <div class="col-lg-6">
                                <label class="form-label fw-semibold">
                                    Alamat <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" wire:model.defer="alamat"
                                    placeholder="Masukkan alamat lengkap">
                                @error('alamat')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- LOKASI & DESKRIPSI --}}
                    <div class="border rounded-4 p-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-danger-subtle text-danger rounded-circle">
                                    <i class="ri-map-pin-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Lokasi & Deskripsi</h6>
                        </div>

                        <div class="row g-3">
                            {{-- Peta --}}
                            <div class="col-12">
                                <label class="form-label fw-semibold">Tautan Google Maps</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="ri-map-pin-line text-danger"></i>
                                    </span>
                                    <input type="text" class="form-control" wire:model.defer="peta"
                                        placeholder="https://maps.google.com/...">
                                </div>
                                <div class="form-text">Tambahkan tautan lokasi Google Maps jika tersedia</div>
                                @error('peta')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- Deskripsi --}}
                            <div class="col-12">
                                <label class="form-label fw-semibold">Deskripsi</label>
                                <textarea class="form-control" rows="4" wire:model.defer="deskripsi"
                                    placeholder="Tambahkan deskripsi kelompok atau catatan tambahan"></textarea>
                                @error('deskripsi')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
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
