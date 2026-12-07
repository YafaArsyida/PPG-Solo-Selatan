<div class="card border-0 shadow-sm rounded-4 overflow-hidden" id="kegiatanGenerusList">
    {{-- HEADER --}}
    <div class="card-header bg-white border-0 p-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
            {{-- TITLE --}}
            <div>
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-sm">
                        <div class="avatar-title bg-primary-subtle text-primary rounded-circle fs-20">
                            <i class="ri-calendar-event-line">
                            </i>
                        </div>
                    </div>

                    <div>
                        <h5 class="fw-bold mb-1">
                            Operasional Kegiatan Pengurus
                        </h5>
                        <small>
                            Kelola presensi, infaq, dan laporan kegiatan yang sedang berjalan
                        </small>
                    </div>
                </div>
            </div>

            {{-- ACTION --}}
            <div class="d-flex gap-2 flex-wrap">
                {{-- IMPORT --}}
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-toggle="modal"
                    data-bs-target="#ExportLaporanExcel">
                    <i class="ri-database-2-line me-1 text-secondary"></i>
                    Export Data
                </button>

                {{-- TAMBAH --}}
                <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal"
                    data-bs-target="#ModalKegiatanCreate"
                    wire:click.prevent="$emit('KegiatanCreate')">
                    <i class="ri-add-line me-1"></i>Tambah Kegiatan
                </button>
            </div>
        </div>
    </div>

    {{-- FILTER --}}
    <div class="card-body border-top border-bottom bg-light-subtle">
        <div class="row g-3 align-items-end">
            {{-- SEARCH --}}
            <div class="col-12 col-lg-6 col-xxl-8">
                <label class="form-label fw-semibold">
                    Cari Kegiatan
                </label>
                <div class="search-box">
                    <input type="text" class="form-control" placeholder="Cari nama kegiatan..."
                        wire:model.debounce.500ms="search">
                    <i class="ri-search-line search-icon">
                    </i>
                </div>
            </div>
            {{-- PERIODE --}}
            <div class="col-12 col-xl-6 col-xxl-4">
                <label class="form-label fw-semibold">
                    Periode
                </label>
                <div class="d-flex align-items-center gap-2">
                    <input type="date" class="form-control rounded-3" wire:model="startDate" value="{{ $startDate }}">
                    <div class="text-muted flex-shrink-0">
                        —
                    </div>
                    <input type="date" class="form-control rounded-3" wire:model="endDate" value="{{ $endDate }}">
                    <button type="button" class="btn btn-soft-secondary btn-icon rounded-circle flex-shrink-0"
                        wire:click="resetTanggal" wire:loading.attr="disabled" wire:target="resetTanggal"
                        title="Reset Tanggal">
                        <i class="ri-refresh-line" wire:loading.remove wire:target="resetTanggal">
                        </i>
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"
                            wire:loading wire:target="resetTanggal"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- TABLE --}}
    <div class="card-body pt-3 position-relative">
        <div wire:loading.flex
            wire:target="search, startDate, endDate, resetTanggal, gotoPage, nextPage, previousPage"
            class="position-absolute top-0 start-0 w-100 h-100 align-items-center justify-content-center bg-white bg-opacity-75"
            style="z-index: 5;">
            <div class="text-center">
                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                <div class="text-muted fs-13 mt-2">
                    Memuat data...
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table id="Laporan" class="table table-hover align-middle table-nowrap mb-0">
                <thead class="table-light">
                    <tr class="text-uppercase fw-semibold">
                        <th class="text-center" width="50">No</th>
                        <th class="text-center" width="50">Status</th>
                        <th>Jadwal</th>
                        <th>Kegiatan</th>
                        <th>Peserta</th>
                        <th class="text-center">Presensi</th>
                        <th class="text-center">Infaq</th>
                        <th class="text-center" width="170">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($listKegiatan as $index => $item)
                    <tr class="fw-semibold">
                        {{-- NO --}}
                        <td class="text-muted text-center">
                            {{ $listKegiatan->firstItem() + $index }}
                        </td>
                        {{-- STATUS --}}
                        <td class="text-center">
                            @if($item->status === 'aktif')
                            <a href="#KegiatanStatus" data-bs-toggle="modal"
                                wire:click.prevent="$emit('KegiatanStatus', {{ $item->ms_kegiatan_pengurus_id }})"
                                class="btn btn-sm btn-success rounded-pill px-3">
                                <i class="ri-radio-button-line me-1"></i>
                                Aktif
                            </a>
                            @else
                            <a href="#KegiatanStatus" data-bs-toggle="modal"
                                wire:click.prevent="$emit('KegiatanStatus', {{ $item->ms_kegiatan_pengurus_id }})"
                                class="btn btn-sm btn-primary rounded-pill px-3">
                                <i class="ri-checkbox-circle-line me-1"></i>
                                Selesai
                            </a>
                            @endif
                        </td>
                        {{-- JADWAL --}}
                        <td class="align-middle">
                            <div>
                                <i class="ri-calendar-event-line text-primary me-1"></i>
                        
                                {{ $item->tanggal
                                ? \App\Http\Controllers\HelperController::formatTanggalIndonesia($item->tanggal, 'd F Y')
                                : '-' }}
                            </div>
                        
                            <div class="text-muted fs-12 mt-1">
                                <i class="ri-time-line me-1"></i>
                                {{ $item->waktu ?: '-' }}
                            </div>
                        </td>
                        
                        {{-- KEGIATAN --}}
                        <td class="align-middle">
                            <div class="fw-semibold text-dark">
                                {{ $item->nama_kegiatan }}
                            </div>
                        
                            @if($item->deskripsi)
                            <div class="text-muted fs-12 mt-1 text-truncate" style="max-width: 250px;" title="{{ $item->deskripsi }}">
                                {{ $item->deskripsi }}
                            </div>
                            @endif
                        </td>

                        {{-- PESERTA --}}
                        <td>
                            Pengurus, Bidang BK, PPG
                        </td>
                        <td class="text-center">
                            {{ $item->hadir_count }}
                            hadir
                            @if($item->izin_count > 0)
                            / {{ $item->izin_count }} izin
                            @endif

                        </td>
                        <td class="text-center">
                            @php $totalInfaq = $item->tr_infaq_pengurus_sum_nominal ?? 0; @endphp {{-- KEGIATAN
                            SELESAI --}} @if($item->status === 'selesai')
                            <span class="btn btn-sm btn-light rounded-pill px-3">
                                <i class="ri-lock-line me-1">
                                </i>
                                Rp {{ number_format($totalInfaq, 0, ',', '.') }}
                            </span>
                            @else {{-- SUDAH ADA INFAQ --}} @if($totalInfaq > 0)
                            <a href="#ModalInfaqEdit" data-bs-toggle="modal"
                                wire:click.prevent="$emit('InfaqEdit', {{ $item->ms_kegiatan_pengurus_id }})"
                                class="btn btn-sm btn-primary rounded-pill px-3">
                                <i class="ri-money-dollar-circle-line me-1">
                                </i>
                                Rp {{ number_format($totalInfaq, 0, ',', '.') }}
                            </a>
                            @else {{-- BELUM ADA --}}
                            <a href="#ModalInfaqCreate" data-bs-toggle="modal"
                                wire:click.prevent="$emit('InfaqCreate', {{ $item->ms_kegiatan_pengurus_id }})"
                                class="btn btn-sm btn-soft-primary rounded-pill px-3">
                                <i class="ri-hand-coin-line me-1">
                                </i>
                                Catat Infaq
                            </a>
                            @endif @endif
                        </td>
                        {{-- AKSI --}}
                        <td>
                            <div class="d-flex justify-content-center gap-2">
                                {{-- DETAIL --}}
                                <a href="#KegiatanDetail" data-bs-toggle="modal"
                                    class="btn btn-soft-primary btn-sm rounded-pill px-3" title="Detail Kegiatan"
                                    wire:click.prevent="$emit('KegiatanDetail', {{ $item->ms_kegiatan_pengurus_id }})">
                                    <i class="ri-eye-line me-1"></i>
                                    Detail
                                </a>
                                {{-- REPORT --}}
                                <a href="javascript:void(0)" data-bs-toggle="offcanvas"
                                    class="btn btn-primary btn-sm rounded-pill px-3" data-bs-target="#KegiatanReport"
                                    aria-controls="KegiatanReport" title="Laporan Kegiatan"
                                    wire:click.prevent="$emit('KegiatanReport', {{ $item->ms_kegiatan_pengurus_id }})">
                                    <i class="ri-file-chart-line"></i>
                                    Laporan
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <div class="d-flex flex-column align-items-center">
                                <div class="avatar-md mb-3">
                                    <div class="avatar-title bg-light text-muted rounded-circle fs-2">
                                        <i class="ri-calendar-event-line"></i>
                                    </div>
                                </div>
                                <h6 class="fw-semibold mb-1">
                                    Belum Ada Data Kegiatan
                                </h6>
                                <p class="text-muted mb-0 fs-13">
                                    Data kegiatan generus akan tampil di sini
                                </p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        <div class="mt-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted fs-13">
                    Menampilkan
                    <span class="fw-semibold">
                        {{ $listKegiatan->firstItem() ?? 0 }}
                    </span>
                    -
                    <span class="fw-semibold">
                        {{ $listKegiatan->lastItem() ?? 0 }}
                    </span>
                    dari
                    <span class="fw-semibold">
                        {{ $listKegiatan->total() }}
                    </span>
                    data Kegiatan
                </div>
                <div>
                    {{ $listKegiatan->links() }}
                </div>
            </div>
        </div>
    </div>
    {{-- MODAL EXPORT --}}
    <div class="modal fade" id="ExportLaporanExcel" tabindex="-1" aria-labelledby="exportRecordLabel" aria-hidden="true"
        wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                {{-- HEADER --}}
                <div class="modal-header border-0 pb-0">
                    <button type="button" class="btn btn-light btn-icon rounded-circle ms-auto" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ri-close-line fs-18"></i>
                    </button>
                </div>

                {{-- BODY --}}
                <div class="modal-body px-4 pb-5 pt-2 text-center">
                    {{-- ICON --}}
                    <div class="mb-4">
                        <div class="avatar-xl mx-auto">
                            <div class="avatar-title bg-success-subtle text-success rounded-circle">
                                <lord-icon src="https://cdn.lordicon.com/fjvfsqea.json" trigger="loop"
                                    colors="primary:#198754,secondary:#198754" style="width:70px;height:70px">
                                </lord-icon>
                            </div>
                        </div>
                    </div>
                    {{-- TITLE --}}
                    <div class="mb-2">
                        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-3">
                            Export Laporan
                        </span>
                        <h3 class="fw-bold mb-2" id="exportRecordLabel">
                            Export Data Kegiatan?
                        </h3>

                        <p class="text-muted mb-0 lh-lg px-lg-4">
                            Laporan kegiatan generus akan diekspor sesuai
                            filter dan data tabel yang sedang ditampilkan.
                        </p>
                    </div>

                    {{-- INFO --}}
                    <div class="alert alert-light border rounded-4 text-start mt-4 mb-0">
                        <div class="d-flex align-items-start gap-3">
                            <div class="flex-shrink-0">
                                <i class="ri-information-line text-primary fs-20"></i>
                            </div>
                            <div>
                                <h6 class="fw-semibold mb-1">
                                    Informasi Export
                                </h6>

                                <p class="text-muted mb-0 fs-13">
                                    File akan diunduh dalam format Excel (.xlsx)
                                    dan hanya mencakup data yang tampil pada tabel.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- FOOTER --}}
                <div class="modal-footer border-0 pt-0 px-4 pb-4 justify-content-center">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                        <i class="ri-close-line me-1"></i>
                        Batal
                    </button>

                    <button type="button" class="btn btn-success rounded-pill px-4" id="konfirmasiExportLaporan"
                        data-bs-dismiss="modal">
                        <i class="ri-file-excel-2-line me-1"></i>
                        Ya, Export
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>