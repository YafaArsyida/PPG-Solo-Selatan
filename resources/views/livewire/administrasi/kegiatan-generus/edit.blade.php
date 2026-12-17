
<div class="modal fade" id="ModalEditKegiatan" tabindex="-1" wire:ignore.self>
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
                        <h5 class="fw-bold mb-1" id="ModalEditKegiatanLabel">
                            Edit Kegiatan Generus
                        </h5>
                        <small class="text-muted">
                            Perbarui informasi, cakupan peserta, jadwal, dan lokasi kegiatan.
                        </small>
                    </div>
                </div>

                <button type="button"
                    class="btn btn-light btn-icon rounded-circle ms-auto"
                    data-bs-dismiss="modal"
                    aria-label="Tutup">
                    <i class="ri-close-line fs-18"></i>
                </button>
            </div>

            <form wire:submit.prevent="update" class="d-flex flex-column overflow-hidden">

                {{-- BODY --}}
                <div class="modal-body p-4">

                    <div class="d-flex justify-content-end mb-3">
                        <small class="text-muted">
                            <span class="text-danger">*</span> Wajib diisi
                        </small>
                    </div>

                    {{-- INFORMASI KEGIATAN --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                    <i class="ri-information-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Informasi Kegiatan</h6>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                Tingkat Kegiatan <span class="text-danger">*</span>
                            </label>

                            <select class="form-select @error('scope') is-invalid @enderror"
                                wire:model="scope">
                                <option value="">Pilih Tingkat</option>
                                @if(in_array('daerah', $allowedScopes, true))
                                    <option value="daerah">Daerah</option>
                                @endif
                                @if(in_array('desa', $allowedScopes, true))
                                    <option value="desa">Desa</option>
                                @endif
                                @if(in_array('kelompok', $allowedScopes, true))
                                    <option value="kelompok">Kelompok</option>
                                @endif
                            </select>

                            @error('scope')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if($scope === 'kelompok')
                            <div class="mb-3" wire:key="edit-scope-kelompok">
                                <label class="form-label">
                                    Penempatan Kelompok <span class="text-danger">*</span>
                                </label>

                                <select class="form-select @error('ms_kelompok_id') is-invalid @enderror"
                                    wire:model="ms_kelompok_id">
                                    <option value="">Pilih Kelompok</option>

                                    @foreach($listKelompok as $k)
                                        <option value="{{ $k->ms_kelompok_id }}">
                                            {{ $k->nama_kelompok }}
                                            @if($k->ms_desa)
                                                - {{ $k->ms_desa->nama_desa }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>

                                @error('ms_kelompok_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        <div class="mb-3">
                            <label class="form-label">Jenjang Peserta</label>

                            <select class="form-select @error('jenjang') is-invalid @enderror"
                                wire:model.defer="jenjang">
                                <option value="semua">Semua Jenjang</option>
                                <option value="caberawit">Caberawit</option>
                                <option value="remaja">Remaja</option>
                                <option value="gp">GP</option>
                                <option value="mandiri">Mandiri</option>
                            </select>

                            @error('jenjang')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label class="form-label">
                                Nama Kegiatan <span class="text-danger">*</span>
                            </label>

                            <input type="text"
                                class="form-control @error('nama_kegiatan') is-invalid @enderror"
                                wire:model.defer="nama_kegiatan"
                                placeholder="Contoh: Pengajian Generus">

                            @error('nama_kegiatan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- JADWAL --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                    <i class="ri-calendar-check-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Jadwal Kegiatan</h6>
                        </div>

                        {{-- PILIHAN TIPE --}}
                        <div class="d-flex flex-column gap-2 mb-3">

                            @foreach([
                                'sekali' => [
                                    'Kegiatan Sekali',
                                    'Satu tanggal pelaksanaan',
                                    'ri-calendar-event-line'
                                ],
                                'rutin' => [
                                    'Kegiatan Rutin',
                                    'Berulang setiap minggu',
                                    'ri-repeat-line'
                                ],
                                'khusus' => [
                                    'Kegiatan Khusus',
                                    'Memiliki beberapa jadwal',
                                    'ri-calendar-schedule-line'
                                ]
                            ] as $value => $item)

                                <label class="border rounded-3 p-3 cursor-pointer
                                    @if($tipe_kegiatan === $value)
                                        border-primary bg-primary-subtle
                                    @endif">

                                    <div class="d-flex align-items-center gap-3">
                                        <input type="radio"
                                            class="form-check-input mt-0"
                                            wire:model="tipe_kegiatan"
                                            value="{{ $value }}">

                                        <i class="{{ $item[2] }} fs-20 text-primary"></i>

                                        <div>
                                            <div class="fw-semibold">
                                                {{ $item[0] }}
                                            </div>
                                            <small class="text-muted">
                                                {{ $item[1] }}
                                            </small>
                                        </div>
                                    </div>
                                </label>
                            @endforeach

                        </div>

                        @error('tipe_kegiatan')
                            <div class="text-danger fs-13 mb-2">{{ $message }}</div>
                        @enderror

                        {{-- KEGIATAN SEKALI --}}
                        @if($tipe_kegiatan === 'sekali')
                            <div class="mb-3">
                                <label class="form-label">
                                    Waktu Kegiatan <span class="text-danger">*</span>
                                </label>

                                <input type="time"
                                    step="1"
                                    class="form-control @error('waktu') is-invalid @enderror"
                                    wire:model.defer="waktu">

                                @error('waktu')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div>
                                <label class="form-label">
                                    Tanggal Kegiatan <span class="text-danger">*</span>
                                </label>

                                <input type="date"
                                    class="form-control @error('tanggal') is-invalid @enderror"
                                    wire:model.defer="tanggal">

                                @error('tanggal')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        {{-- KEGIATAN RUTIN --}}
                        @if($tipe_kegiatan === 'rutin')
                            <div class="mb-3">
                                <label class="form-label">
                                    Waktu Kegiatan <span class="text-danger">*</span>
                                </label>

                                <input type="time"
                                    step="1"
                                    class="form-control @error('waktu') is-invalid @enderror"
                                    wire:model.defer="waktu">

                                @error('waktu')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <label class="form-label">
                                Hari Rutin <span class="text-danger">*</span>
                            </label>

                            <div class="row g-2">
                                @foreach($listHari as $key => $label)
                                    <div class="col-6">
                                        <label class="border rounded-3 p-2 w-100 cursor-pointer
                                            @if(in_array($key, $hari_rutin ?? []))
                                                border-primary bg-primary-subtle
                                            @endif">

                                            <div class="form-check mb-0">
                                                <input class="form-check-input"
                                                    type="checkbox"
                                                    wire:model="hari_rutin"
                                                    value="{{ $key }}"
                                                    id="edit_hari_{{ $key }}">

                                                <span class="form-check-label">
                                                    {{ $label }}
                                                </span>
                                            </div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>

                            @error('hari_rutin')
                                <div class="text-danger fs-13 mt-2">{{ $message }}</div>
                            @enderror

                            <div class="alert alert-info border-0 rounded-3 mt-3 mb-0">
                                <small>
                                    <i class="ri-information-line me-1"></i>
                                    Lokasi dapat disesuaikan kembali saat presensi.
                                </small>
                            </div>
                        @endif

                        {{-- KEGIATAN KHUSUS --}}
                        @if($tipe_kegiatan === 'khusus')
                            <div class="alert alert-warning border-0 rounded-3 mb-3">
                                <small>
                                    <i class="ri-information-line me-1"></i>
                                    Satu kegiatan dapat memiliki beberapa tanggal dan waktu pelaksanaan.
                                </small>
                            </div>

                            @foreach($jadwal_khusus as $index => $jadwal)
                                <div class="border rounded-3 p-3 mb-3"
                                    wire:key="edit-jadwal-khusus-{{ $index }}">

                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="fw-semibold">
                                            Jadwal {{ $index + 1 }}
                                        </span>

                                        <button type="button"
                                            class="btn btn-soft-danger btn-sm"
                                            wire:click="removeJadwalKhusus({{ $index }})">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Tanggal</label>

                                        <input type="date"
                                            class="form-control @error('jadwal_khusus.'.$index.'.tanggal') is-invalid @enderror"
                                            wire:model="jadwal_khusus.{{ $index }}.tanggal">

                                        @error('jadwal_khusus.'.$index.'.tanggal')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="form-label">Waktu</label>

                                        <input type="time"
                                            step="1"
                                            class="form-control @error('jadwal_khusus.'.$index.'.waktu') is-invalid @enderror"
                                            wire:model="jadwal_khusus.{{ $index }}.waktu">

                                        @error('jadwal_khusus.'.$index.'.waktu')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            @endforeach

                            @error('jadwal_khusus')
                                <div class="text-danger fs-13 mb-2">{{ $message }}</div>
                            @enderror

                            <button type="button"
                                class="btn btn-soft-primary btn-sm rounded-pill px-3"
                                wire:click="addJadwalKhusus">
                                <i class="ri-add-line me-1"></i>
                                Tambah Jadwal
                            </button>
                        @endif
                    </div>

                    {{-- LOKASI --}}
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-danger-subtle text-danger rounded-circle">
                                    <i class="ri-map-pin-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Lokasi Kegiatan</h6>
                        </div>

                        @if($scope && $lokasi_default)
                            <div class="border rounded-3 p-3 mb-3 bg-light-subtle">
                                <div class="fw-semibold mb-1">
                                    <i class="ri-building-line text-success me-1"></i>
                                    {{ $lokasi_default['tempat'] ?? '-' }}
                                </div>

                                <small class="text-muted d-block mb-2">
                                    {{ $lokasi_default['alamat'] ?? '-' }}
                                </small>

                                @if(!empty($lokasi_default['peta']))
                                    <a href="{{ $lokasi_default['peta'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn btn-sm btn-soft-primary rounded-pill">
                                        <i class="ri-map-pin-line me-1"></i>
                                        Lihat Peta
                                    </a>
                                @endif
                            </div>
                        @endif

                        <div class="form-check form-switch form-switch-md mb-3">
                            <input class="form-check-input"
                                type="checkbox"
                                wire:model="use_custom_lokasi"
                                id="editUseCustomLokasi">

                            <label class="form-check-label fw-semibold"
                                for="editUseCustomLokasi">
                                Gunakan lokasi alternatif
                            </label>
                        </div>

                        @if($use_custom_lokasi)
                            <div class="border rounded-3 p-3 bg-light-subtle">

                                <div class="mb-3">
                                    <label class="form-label">Nama Tempat</label>

                                    <input type="text"
                                        class="form-control @error('tempat') is-invalid @enderror"
                                        wire:model.defer="tempat"
                                        placeholder="Contoh: Aula Desa">

                                    @error('tempat')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Link Peta / Google Maps</label>

                                    <input type="url"
                                        class="form-control @error('peta') is-invalid @enderror"
                                        wire:model.defer="peta"
                                        placeholder="https://maps.google.com/...">

                                    @error('peta')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div>
                                    <label class="form-label">Alamat Lengkap</label>

                                    <textarea rows="2"
                                        class="form-control @error('alamat') is-invalid @enderror"
                                        wire:model.defer="alamat"
                                        placeholder="Masukkan alamat lokasi kegiatan"></textarea>

                                    @error('alamat')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                            </div>
                        @endif
                    </div>

                    {{-- DESKRIPSI --}}
                    <div class="border rounded-4 p-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="avatar-xs">
                                <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                                    <i class="ri-file-text-line"></i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-0">Deskripsi Kegiatan</h6>
                        </div>

                        <textarea
                            class="form-control @error('deskripsi') is-invalid @enderror"
                            rows="3"
                            wire:model.defer="deskripsi"
                            placeholder="Tambahkan catatan atau deskripsi kegiatan..."></textarea>

                        @error('deskripsi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

                {{-- FOOTER --}}
                <div class="modal-footer border-top px-4 py-3">

                    <button type="button"
                        class="btn btn-light rounded-pill px-4"
                        data-bs-dismiss="modal">
                        <i class="ri-close-line me-1"></i>
                        Batal
                    </button>

                    <button type="submit"
                        class="btn btn-primary rounded-pill px-4"
                        wire:loading.attr="disabled"
                        wire:target="update">

                        <span wire:loading.remove wire:target="update">
                            <i class="ri-save-3-line me-1"></i>
                            Perbarui Kegiatan
                        </span>

                        <span wire:loading wire:target="update">
                            <span class="spinner-border spinner-border-sm me-1"
                                role="status"
                                aria-hidden="true"></span>
                            Memperbarui...
                        </span>
                    </button>

                </div>
            </form>
        </div>
    </div>
</div>
