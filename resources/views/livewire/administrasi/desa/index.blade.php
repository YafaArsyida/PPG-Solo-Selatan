<div class="card border-0 shadow-sm rounded-4 overflow-hidden" id="desaList">
    {{-- PARAMETER & FILTER --}}
    <div class="card-body border-bottom bg-light-subtle">
        <div class="row g-3 align-items-end">
            {{-- SEARCH --}}
            <div class="col-xxl-7 col-lg-6">
                <label class="form-label fw-semibold">
                    Pencarian Desa
                </label>
                <div class="position-relative">
                    <input type="text" class="form-control ps-5" wire:model.debounce.300ms="search"
                        placeholder="Cari nama desa atau masjid...">
                    <i class="ri-search-line position-absolute top-50 start-0 translate-middle-y ms-3 text-muted fs-18">
                    </i>
                </div>
            </div>
            {{-- ACTION --}}
            <div class="col-xxl-5 col-lg-6">
                <div class="d-flex justify-content-lg-end gap-2 flex-wrap">
                    <button type="button" class="btn btn-light border rounded-pill px-3" wire:click="resetFilter"
                        wire:loading.attr="disabled" wire:target="resetFilter,search">
                        <i class="ri-refresh-line me-1"></i>
                        Reset
                    </button>
                    <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal"
                        data-bs-target="#ModalDesaCreate" wire:click="$emit('DesaCreate')">
                        <i class="ri-add-line me-1"></i>
                        Tambah Desa
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- DATA --}}
    <div class="card-body position-relative">
        {{-- LOADING STATE --}}
        <div wire:loading.flex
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
            <table class="table table-nowrap table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="text-uppercase fw-semibold">
                        <th width="60" class="text-center">No</th>
                        <th>Informasi Desa</th>
                        <th class="text-center" width="220">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $index => $kat)
                    <tr wire:key="desa-{{ $kat->ms_desa_id }}">
                        {{-- NO --}}
                        <td class="text-center">
                            <span class="badge bg-light text-dark rounded-pill px-3 py-2">
                                {{ $data->firstItem() + $index }}
                            </span>
                        </td>
                        {{-- INFORMASI --}}
                        <td>
                            <div class="fw-semibold mb-1">
                                Desa {{ $kat->nama_desa }}
                            </div>
                            <small class="text-muted">
                                <i class="ri-building-2-line me-1"></i>
                                {{ $kat->nama_masjid ?? 'Masjid belum tersedia' }}
                            </small>
                        </td>
                        {{-- ACTION --}}
                        <td>
                            <div class="d-flex justify-content-center gap-2 flex-wrap">
                                {{-- DETAIL --}}
                                <a href="#ModalDetailDesa" data-bs-toggle="modal"
                                    class="btn btn-soft-primary btn-sm rounded-pill px-3" title="Lihat detail desa"
                                    wire:click.prevent="$emit('detailDesa', {{ $kat->ms_desa_id }})">
                                    <i class="ri-eye-line me-1"></i>
                                    Detail
                                </a>
                                {{-- EDIT --}}
                                <a href="#ModalEditDesa" data-bs-toggle="modal"
                                    class="btn btn-primary btn-sm rounded-pill px-3 text-white" title="Edit data desa"
                                    wire:click.prevent="$emit('loadDataDesa', {{ $kat->ms_desa_id }})">
                                    <i class="ri-pencil-line me-1"></i>
                                    Edit
                                </a>
                                {{-- DELETE --}}
                                <a href="#ModalDeleteDesa" data-bs-toggle="modal"
                                    class="btn btn-soft-danger btn-sm rounded-pill px-3" title="Hapus data desa"
                                    wire:click.prevent="$emit('DesaDelete', {{ $kat->ms_desa_id }})">
                                    <i class="ri-delete-bin-5-line me-1"></i>
                                    Hapus
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3">
                            <div class="text-center py-5">
                                <div class="avatar-md mx-auto mb-3">
                                    <div class="avatar-title bg-light text-muted rounded-circle">
                                        <i class="ri-inbox-2-line fs-2"></i>
                                    </div>
                                </div>
                                <h6 class="fw-semibold mb-1">
                                    Data desa kosong
                                </h6>
                                <p class="text-muted mb-0 fs-13">
                                    Belum ada data desa yang tersedia atau cocok dengan pencarian.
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
                    <span class="fw-semibold">{{ $data->firstItem() ?? 0 }}</span>
                    -
                    <span class="fw-semibold">{{ $data->lastItem() ?? 0 }}</span>
                    dari
                    <span class="fw-semibold">{{ $data->total() }}</span>
                    data desa
                </div>
                <div>
                    {{ $data->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
