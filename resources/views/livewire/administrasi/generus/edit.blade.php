<div wire:ignore.self class="modal fade" id="ModalEditGenerus" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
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
                            Edit Data Generus
                        </h5>
                        <small class="text-muted">
                            Perbarui informasi generasi penerus dengan lebih rapi dan terstruktur.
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
                            {{-- KELOMPOK --}}
                            <div class="col-lg-3">
                                <label class="form-label fw-semibold">
                                    Kelompok <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" wire:model.defer="ms_kelompok_id">
                                    <option value="">-- Pilih Kelompok --</option>
                                    @foreach($listKelompok as $k)
                                        <option value="{{ $k->ms_kelompok_id }}">{{ $k->nama_kelompok }}</option>
                                    @endforeach
                                </select>
                                @error('ms_kelompok_id')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- NAMA --}}
                            <div class="col-lg-5">
                                <label class="form-label fw-semibold">
                                    Nama Generus <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" wire:model.defer="nama_generus"
                                    placeholder="Masukkan nama lengkap generus">
                                @error('nama_generus')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- TELEPON --}}
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">Nomor Telepon</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light">
                                        <i class="ri-smartphone-line"></i>
                                    </span>
                                    <input type="text" class="form-control" wire:model.defer="nomor_telepon"
                                        placeholder="08xxxxxxxxxx">
                                </div>
                                @error('nomor_telepon')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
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
                            {{-- TEMPAT LAHIR --}}
                            <div class="col-lg-5">
                                <label class="form-label fw-semibold">Tempat Lahir</label>
                                <input type="text" class="form-control" wire:model.defer="tempat_lahir"
                                    placeholder="Contoh : Jakarta">
                                @error('tempat_lahir')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- TANGGAL LAHIR --}}
                            <div class="col-lg-3">
                                <label class="form-label fw-semibold">Tanggal Lahir</label>
                                <input type="date" class="form-control" wire:model.defer="tanggal_lahir">
                                @error('tanggal_lahir')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- JENIS KELAMIN --}}
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">
                                    Jenis Kelamin <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" wire:model.defer="jenis_kelamin">
                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                    <option value="laki-laki">Laki-laki</option>
                                    <option value="perempuan">Perempuan</option>
                                </select>
                                @error('jenis_kelamin')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                            {{-- Status Sambung --}}
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">
                                    Status Sambung <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" wire:model.defer="status_generus">
                                    <option value="">-- Pilih Status Sambung --</option>
                                    <option value="sambung">Sambung</option>
                                    <option value="pindah sambung">Pindah Sambung</option>
                                    <option class="text-danger" value="nonaktif">Non-Aktif</option>
                                </select>
                                @error('status_generus')
                                    <small class="text-danger d-block mt-1">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- INFORMASI LOKASI --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-danger-subtle text-danger rounded-circle">
                                    <i class="ri-map-pin-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Informasi Lokasi</h6>
                        </div>

                        <label class="form-label fw-semibold">Alamat</label>
                        <textarea class="form-control" rows="3" wire:model.defer="alamat"
                            placeholder="Masukkan alamat tempat tinggal"></textarea>
                        @error('alamat')
                            <small class="text-danger d-block mt-1">{{ $message }}</small>
                        @enderror
                    </div>

                    {{-- CATATAN TAMBAHAN --}}
                    <div class="border rounded-4 p-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                                    <i class="ri-file-text-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Catatan Tambahan</h6>
                        </div>

                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea class="form-control" rows="4" wire:model.defer="deskripsi"
                            placeholder="Tambahkan catatan tambahan jika diperlukan"></textarea>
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
