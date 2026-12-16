<div>
    {{-- STATISTIK --}}
    <div class="row g-3 mb-3">
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm flex-shrink-0">
                            <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                <i class="ri-team-line fs-18"></i>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted fs-13">Total Generus</div>
                            <h4 class="fw-bold mb-0">{{ number_format($statistik['total'], 0, ',', '.') }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm flex-shrink-0">
                            <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                <i class="ri-user-follow-line fs-18"></i>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted fs-13">Sudah Punya Akun</div>
                            <h4 class="fw-bold mb-0">{{ number_format($statistik['sudah'], 0, ',', '.') }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm flex-shrink-0">
                            <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                                <i class="ri-user-add-line fs-18"></i>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted fs-13">Belum Punya Akun</div>
                            <h4 class="fw-bold mb-0">{{ number_format($statistik['belum'], 0, ',', '.') }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-sm flex-shrink-0">
                            <div class="avatar-title bg-danger-subtle text-danger rounded-circle">
                                <i class="ri-user-unfollow-line fs-18"></i>
                            </div>
                        </div>
                        <div>
                            <div class="text-muted fs-13">Akun Nonaktif</div>
                            <h4 class="fw-bold mb-0">{{ number_format($statistik['nonaktif'], 0, ',', '.') }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- DAFTAR GENERUS --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white border-0 p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm flex-shrink-0">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                            <i class="ri-shield-user-line fs-18"></i>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">Daftar Generus &amp; Akun</h5>
                        <small class="text-muted">
                            Akun portal TemanGenerus dikelola dari data Generus yang terhubung
                        </small>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-primary rounded-pill px-4 shadow-sm"
                        wire:click="generateAllMissing" wire:loading.attr="disabled"
                        wire:target="generateAllMissing">
                        <span wire:loading.remove wire:target="generateAllMissing">
                            <i class="ri-user-add-line me-1"></i>
                            Generate Semua Akun
                        </span>
                        <span wire:loading wire:target="generateAllMissing">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            Memproses...
                        </span>
                    </button>

                    @if($selectedDesa || $selectedKelompok)
                    <button type="button" class="btn btn-success rounded-pill px-4 shadow-sm"
                        wire:click="generateFiltered" wire:loading.attr="disabled"
                        wire:target="generateFiltered">
                        <span wire:loading.remove wire:target="generateFiltered">
                            <i class="ri-filter-3-line me-1"></i>
                            Generate sesuai Filter
                        </span>
                        <span wire:loading wire:target="generateFiltered">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            Memproses...
                        </span>
                    </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- FILTER --}}
        <div class="card-body border-top bg-light-subtle">
            <div class="row g-3 align-items-end">
                <div class="col-xxl-4 col-lg-6">
                    <label class="form-label fw-semibold">Cari Nama Generus</label>
                    <div class="search-box">
                        <input type="text" class="form-control rounded-3" wire:model.debounce.400ms="search"
                            placeholder="Ketik nama generus...">
                        <i class="ri-search-line search-icon"></i>
                    </div>
                </div>

                <div class="col-xxl-2 col-lg-2 col-sm-6">
                    <label class="form-label fw-semibold">Desa</label>
                    <select class="form-select" wire:model="selectedDesa">
                        <option value="">Semua Desa</option>
                        @foreach($desaOptions as $desa)
                        <option value="{{ $desa->ms_desa_id }}">{{ $desa->nama_desa }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xxl-2 col-lg-2 col-sm-6">
                    <label class="form-label fw-semibold">Kelompok</label>
                    <select class="form-select" wire:model="selectedKelompok">
                        <option value="">Semua Kelompok</option>
                        @foreach($kelompokOptions as $kelompok)
                        <option value="{{ $kelompok->ms_kelompok_id }}">{{ $kelompok->nama_kelompok }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-xxl-2 col-lg-2 col-sm-6">
                    <label class="form-label fw-semibold">Status Akun</label>
                    <select class="form-select" wire:model="statusAkun">
                        <option value="">Semua Status</option>
                        <option value="sudah">Sudah Ada Akun</option>
                        <option value="belum">Belum Ada Akun</option>
                        <option value="nonaktif">Akun Nonaktif</option>
                    </select>
                </div>

                <div class="col-xxl-2 col-lg-12 col-sm-6">
                    <button type="button" class="btn btn-light border w-100 rounded-pill" wire:click="resetFilter"
                        wire:loading.attr="disabled"
                        wire:target="resetFilter,search,selectedDesa,selectedKelompok,statusAkun">
                        <i class="ri-refresh-line me-1"></i>
                        Reset Filter
                    </button>
                </div>
            </div>
        </div>

        {{-- TABEL --}}
        <div class="card-body">
            <div class="position-relative">
                <div wire:loading.flex
                    wire:target="search,selectedDesa,selectedKelompok,statusAkun,resetFilter,generateAllMissing,generateFiltered,generateForGenerus,prepareResetPassword,confirmResetPassword,showAccountInfo,gotoPage,nextPage,previousPage"
                    class="position-absolute top-0 start-0 w-100 h-100 align-items-center justify-content-center bg-white bg-opacity-75"
                    style="z-index: 5;">
                    <div class="text-center">
                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                        <div class="text-muted fs-13 mt-2">Memuat data...</div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle table-nowrap mb-0">
                        <thead class="table-light">
                            <tr class="text-uppercase fw-semibold">
                                <th width="60" class="text-center">No</th>
                                <th>Nama Generus</th>
                                <th>Kelompok</th>
                                <th>Desa</th>
                                <th>Username</th>
                                <th>Status Akun</th>
                                <th width="240" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($listGenerus as $row)
                            <tr wire:key="akun-generus-{{ $row->ms_generus_id }}">
                                <td class="text-center text-muted fw-semibold">
                                    {{ ($listGenerus->currentPage() - 1) * $listGenerus->perPage() + $loop->iteration }}
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar-xs flex-shrink-0">
                                            <div class="avatar-title rounded-circle
                                                {{ $row->jenis_kelamin == 'perempuan' ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }}">
                                                <i class="ri-user-line"></i>
                                            </div>
                                        </div>
                                        <div class="fw-semibold">{{ $row->nama_generus }}</div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-body border px-3 py-2 fw-medium">
                                        <i class="ri-group-line me-1 text-primary"></i>
                                        {{ optional($row->ms_kelompok)->nama_kelompok ?? '-' }}
                                    </span>
                                </td>
                                <td>{{ optional(optional($row->ms_kelompok)->ms_desa)->nama_desa ?? '-' }}</td>
                                <td>
                                    @if($row->pengguna)
                                    <span class="fw-semibold font-monospace">{{ $row->pengguna->username ?? '-' }}</span>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if(! $row->pengguna)
                                    <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2">
                                        Belum Ada Akun
                                    </span>
                                    @elseif($row->pengguna->is_active)
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">
                                        Aktif
                                    </span>
                                    @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2">
                                        Nonaktif
                                    </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-2">
                                        @if(! $row->pengguna)
                                        <button type="button" class="btn btn-primary btn-sm rounded-pill px-3"
                                            wire:click="generateForGenerus({{ $row->ms_generus_id }})"
                                            wire:loading.attr="disabled" wire:target="generateForGenerus">
                                            <span wire:loading.remove wire:target="generateForGenerus">
                                                <i class="ri-user-add-line me-1"></i>
                                                Generate
                                            </span>
                                            <span wire:loading wire:target="generateForGenerus">
                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                            </span>
                                        </button>
                                        @else
                                        <button type="button" class="btn btn-soft-info btn-sm rounded-pill px-3"
                                            wire:click="showAccountInfo({{ $row->ms_generus_id }})"
                                            wire:loading.attr="disabled" wire:target="showAccountInfo">
                                            <i class="ri-information-line me-1"></i>
                                            Info
                                        </button>
                                        <button type="button" class="btn btn-soft-warning btn-sm rounded-pill px-3"
                                            wire:click="prepareResetPassword({{ $row->ms_generus_id }})"
                                            wire:loading.attr="disabled" wire:target="prepareResetPassword">
                                            <i class="ri-lock-password-line me-1"></i>
                                            Reset Password
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center">
                                        <div class="avatar-md mb-3">
                                            <div class="avatar-title bg-light text-muted rounded-circle">
                                                <i class="ri-user-search-line fs-2"></i>
                                            </div>
                                        </div>
                                        <h6 class="fw-semibold mb-1">Tidak Ada Data Generus</h6>
                                        <p class="text-muted mb-0 fs-13">
                                            Data generus belum tersedia atau belum ditemukan sesuai filter.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="text-muted fs-13">
                            Menampilkan
                            <span class="fw-semibold">{{ $listGenerus->firstItem() ?? 0 }}</span>
                            -
                            <span class="fw-semibold">{{ $listGenerus->lastItem() ?? 0 }}</span>
                            dari
                            <span class="fw-semibold">{{ $listGenerus->total() }}</span>
                            data Generus
                        </div>
                        <div>
                            {{ $listGenerus->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL KREDENSIAL --}}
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
                        aria-label="Close" wire:click="closeCredentials">
                        <i class="ri-close-line fs-18"></i>
                    </button>
                </div>

                <div class="modal-body px-4 pb-3">
                    <div class="alert alert-warning border-0 rounded-4 d-flex align-items-start mb-3">
                        <div class="me-3 fs-3">
                            <i class="ri-error-warning-line"></i>
                        </div>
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
                                @forelse($credentials as $index => $credential)
                                <tr>
                                    <td class="text-center text-muted fw-semibold">{{ $index + 1 }}</td>
                                    <td class="fw-semibold">{{ $credential['nama_generus'] ?? '-' }}</td>
                                    <td><code class="font-monospace">{{ $credential['username'] ?? '-' }}</code></td>
                                    <td><code class="font-monospace text-danger fw-bold">{{ $credential['password'] ?? '-' }}</code></td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Tidak ada kredensial untuk ditampilkan.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal"
                        wire:click="closeCredentials">
                        <i class="ri-close-line me-1"></i>
                        Tutup
                    </button>
                    <button type="button" class="btn btn-success rounded-pill px-4" wire:click="exportCredentials"
                        wire:loading.attr="disabled" wire:target="exportCredentials"
                        @if(empty($credentials)) disabled @endif>
                        <span wire:loading.remove wire:target="exportCredentials">
                            <i class="ri-file-excel-2-line me-1"></i>
                            Export Excel
                        </span>
                        <span wire:loading wire:target="exportCredentials">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            Menyiapkan...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI RESET PASSWORD --}}
    <div wire:ignore.self class="modal fade zoomIn" id="ModalKonfirmasiResetAkunGenerus" tabindex="-1"
        aria-labelledby="ModalKonfirmasiResetAkunGenerusLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-0 pb-0">
                    <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto"
                        data-bs-dismiss="modal" aria-label="Close" wire:click="cancelResetPassword">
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
                            Password untuk <span class="fw-semibold text-dark">{{ $resetTargetName }}</span>
                            akan diganti dengan password acak baru. Username dan data Generus tidak berubah.
                        </p>
                    </div>
                    <div class="alert alert-warning border-0 rounded-4 text-start d-flex align-items-start mb-4">
                        <div class="me-3 fs-3">
                            <i class="ri-error-warning-line"></i>
                        </div>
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
                            <i class="ri-close-line me-1"></i>
                            Batal
                        </button>
                        <button type="button" class="btn btn-danger rounded-pill px-4"
                            wire:click="confirmResetPassword" wire:loading.attr="disabled"
                            wire:target="confirmResetPassword">
                            <span wire:loading.remove wire:target="confirmResetPassword">
                                <i class="ri-refresh-line me-1"></i>
                                Ya, Reset Password
                            </span>
                            <span wire:loading wire:target="confirmResetPassword">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                Memproses...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL INFO AKUN --}}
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
                    <button type="button" class="btn btn-light btn-icon rounded-circle" data-bs-dismiss="modal"
                        aria-label="Close">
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
