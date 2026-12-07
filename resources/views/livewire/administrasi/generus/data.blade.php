<div class="card mb-0">
    <div class="table-responsive">
        <table id="DataGenerus" class="table table-hover align-middle table-nowrap mb-0">
            <thead class="table-light">
                <tr class="text-uppercase fw-semibold">
                    <th width="60" class="text-center">No</th>
                    <th>Generus</th>
                    <th>L/P</th>
                    <th>Status</th>
                    <th>Kontak</th>
                    <th>Kelompok</th>
                    <th class="text-center">Usia</th>
                    <th>Jenjang</th>
                    <th width="240" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($listGenerus as $row)
                <tr wire:key="generus-{{ $activeTab ?? 'semua' }}-{{ $row->ms_generus_id }}">
                    <td class="text-center text-muted fw-semibold">
                        {{ ($listGenerus->currentPage() - 1) * $listGenerus->perPage() + $loop->iteration }}
                    </td>
                    {{-- NAMA --}}
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-xs flex-shrink-0">
                                <div class="avatar-title
                                    {{ $row->jenis_kelamin == 'perempuan'
                                        ? 'bg-danger-subtle text-danger'
                                        : 'bg-primary-subtle text-primary'
                                    }}
                                    rounded-circle">
                                    <i class="ri-user-line"></i>
                                </div>
                            </div>

                            <div class="fw-semibold">
                                {{ $row->nama_generus }}
                            </div>
                        </div>
                    </td>
                    {{-- JENIS KELAMIN --}}
                    <td>
                        @if($row->jenis_kelamin)
                        <span class="badge {{ $row->jenis_kelamin == 'perempuan' ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }} rounded-pill">
                            {{ $row->jenis_kelamin == 'perempuan' ? 'P' : 'L' }}
                        </span>
                        @else
                        <span class="text-muted">-</span>
                        @endif
                    </td>
                    {{-- STATUS --}}
                    <td>
                        @php
                            $statusClass = match ($row->status_generus) {
                                'sambung' => 'success',
                                'pindah sambung' => 'info',
                                'nonaktif' => 'secondary',
                                default => 'light',
                            };
                        @endphp
                        <span class="badge bg-{{ $statusClass }}-subtle text-{{ $statusClass }} rounded-pill px-3 py-2">
                            {{ ucwords(str_replace('_', ' ', $row->status_generus ?? '-')) }}
                        </span>
                    </td>
                    {{-- TELEPON --}}
                    <td>
                        @if($row->nomor_telepon)
                        <div class="d-flex align-items-center text-success">
                            <i class="ri-whatsapp-line me-2 fs-16">
                            </i>
                            <span class="fw-medium">
                                {{ $row->nomor_telepon }}
                            </span>
                        </div>
                        @else
                        <span class="text-muted">
                            -
                        </span>
                        @endif
                    </td>
                    {{-- KELOMPOK --}}
                    <td>
                        <span class="badge bg-light text-body border px-3 py-2 fw-medium">
                            <i class="ri-group-line me-1 text-primary">
                            </i>
                            {{ $row->ms_kelompok->nama_kelompok ?? '-' }}
                        </span>
                    </td>
                    {{-- USIA --}}
                    <td class="text-center">
                        @if($row->usia)
                        <div class="fw-semibold">
                            {{ $row->usia }} Tahun
                        </div>
                        @else
                        <span class="text-muted">
                            -
                        </span>
                        @endif
                    </td>
                    {{-- JENJANG --}}
                    <td>
                        @if($row->usia)
                        <div class="d-flex flex-wrap gap-1">
                            @foreach($row->jenjang_usia as $jenjang)
                            <span class="badge bg-light text-dark border">
                                {{ ucfirst(str_replace('_', ' ', $jenjang)) }}
                            </span>
                            @endforeach
                        </div>
                        @else
                        <span class="text-muted">
                            -
                        </span>
                        @endif
                    </td>
                    {{-- AKSI --}}
                    <td>
                        <div class="d-flex justify-content-center gap-2">
                            {{-- DETAIL --}}
                            <a href="#ModalDetailGenerus" data-bs-toggle="modal"
                                class="btn btn-soft-primary btn-sm rounded-pill px-3" title="Lihat Detail Generus"
                                wire:click.prevent="$emit('GenerusDetail', {{ $row->ms_generus_id }})">
                                <i class="ri-eye-line me-1"></i>
                                Detail
                            </a>

                            {{-- EDIT --}}
                            <a href="#ModalEditGenerus" data-bs-toggle="modal"
                                class="btn btn-primary btn-sm rounded-pill px-3" title="Edit Data Generus"
                                wire:click.prevent="$emit('GenerusEdit', {{ $row->ms_generus_id }})">
                                <i class="ri-pencil-line me-1"></i>
                                Edit
                            </a>

                            {{-- DELETE --}}
                            <a href="#ModalDeleteGenerus" data-bs-toggle="modal"
                                class="btn btn-soft-danger btn-sm rounded-pill px-3" title="Hapus Data Generus"
                                wire:click.prevent="$emit('GenerusDelete', {{ $row->ms_generus_id }})">
                                <i class="ri-delete-bin-5-line me-1"></i>
                                Hapus
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5">
                        <div class="d-flex flex-column align-items-center">
                            <div class="avatar-md mb-3">
                                <div class="avatar-title bg-light text-muted rounded-circle">
                                    <i class="ri-user-search-line fs-2">
                                    </i>
                                </div>
                            </div>
                            <h6 class="fw-semibold mb-1">
                                Tidak Ada Data Generus
                            </h6>
                            <p class="text-muted mb-0 fs-13">
                                Data generus belum tersedia atau belum ditemukan.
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
                    {{ $listGenerus->firstItem() ?? 0 }}
                </span>
                -
                <span class="fw-semibold">
                    {{ $listGenerus->lastItem() ?? 0 }}
                </span>
                dari
                <span class="fw-semibold">
                    {{ $listGenerus->total() }}
                </span>
                data Generus
            </div>
            <div>
                {{ $listGenerus->links() }}
            </div>
        </div>
    </div>
</div>
