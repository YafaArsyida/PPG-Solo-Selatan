<div class="d-flex align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-1">Riwayat Presensi</h5>
        <div class="text-muted fs-13">Catatan kehadiran kegiatan Anda.</div>
    </div>
    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
        {{ number_format($listPresensi->total(), 0, ',', '.') }} Catatan
    </span>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body p-3">
        <div class="row g-2 align-items-end">
            <div class="col-6">
                <label for="filter-bulan" class="form-label fs-12 text-muted mb-1">Bulan</label>
                <input type="month" id="filter-bulan" class="form-control form-control-sm rounded-3"
                    wire:model="bulan">
            </div>
            <div class="col-6">
                <label for="filter-status" class="form-label fs-12 text-muted mb-1">Status</label>
                <select id="filter-status" class="form-select form-select-sm rounded-3" wire:model="status">
                    <option value="">Semua Status</option>
                    <option value="hadir">Hadir</option>
                    <option value="izin">Izin</option>
                    <option value="alpha">Alpha</option>
                </select>
            </div>
            <div class="col-12">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-light border btn-sm rounded-pill px-3"
                        wire:click="resetFilter">
                        <i class="ri-refresh-line me-1"></i>Reset Filter
                    </button>
                    <span class="text-muted fs-12" wire:loading wire:target="bulan,status,resetFilter">
                        Memuat data...
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

@forelse($listPresensi as $presensi)
@php
    $statusClass = match ($presensi->status_hadir) {
        'hadir' => 'success',
        'izin' => 'warning',
        default => 'danger',
    };
    $kegiatan = $presensi->ms_kegiatan_generus;
    $lokasiFinal = $kegiatan ? $kegiatan->lokasi_final : [];
    $namaKegiatan = optional($kegiatan)->nama_kegiatan ?? 'Kegiatan';
    $lokasi = $presensi->tempat ?: ($lokasiFinal['tempat'] ?? null);
    $lokasi = $lokasi && $lokasi !== '-' ? $lokasi : null;
@endphp
<div class="card border-0 shadow-sm rounded-4 mb-2" wire:key="presensi-{{ $presensi->presensi_kegiatan_generus_id }}">
    <div class="card-body p-3">
        <div class="d-flex align-items-start justify-content-between gap-2">
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
                    <span class="badge bg-{{ $statusClass }}-subtle text-{{ $statusClass }} rounded-pill px-3 py-2">
                        {{ ucfirst($presensi->status_hadir) }}
                    </span>
                    <span class="badge bg-light text-body border rounded-pill px-3 py-2">
                        <i class="ri-shield-check-line me-1"></i>
                        {{ $presensi->verifikasi ? $presensi->verifikasi_label : 'Manual' }}
                    </span>
                </div>

                <h6 class="fw-semibold mb-1 text-truncate">{{ $namaKegiatan }}</h6>

                <div class="text-muted fs-12 mb-1">
                    <i class="ri-calendar-line me-1"></i>
                    {{ $presensi->tanggal_presensi ? \Carbon\Carbon::parse($presensi->tanggal_presensi)->translatedFormat('d M Y') : '-' }}
                    @if($presensi->waktu_hadir)
                    &middot; {{ \Carbon\Carbon::parse($presensi->waktu_hadir)->format('H:i') }}
                    @endif
                </div>

                @if($lokasi)
                <div class="text-muted fs-12 text-truncate">
                    <i class="ri-map-pin-line me-1"></i>{{ $lokasi }}
                </div>
                @endif
            </div>

            <a href="{{ route('generus.riwayat.detail', $presensi->presensi_kegiatan_generus_id) }}"
                class="btn btn-light border btn-sm rounded-circle flex-shrink-0" title="Lihat detail">
                <i class="ri-arrow-right-s-line"></i>
            </a>
        </div>
    </div>
</div>
@empty
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body text-center py-4 px-3">
        <div class="avatar-md mx-auto mb-2">
            <div class="avatar-title bg-light text-muted rounded-circle">
                <i class="ri-calendar-close-line fs-4"></i>
            </div>
        </div>
        <div class="fw-semibold mb-1">Tidak ada catatan presensi</div>
        <div class="text-muted fs-13 mb-3">
            {{ $bulan || $status ? 'Coba ubah atau reset filter.' : 'Catatan kehadiran akan tampil di sini.' }}
        </div>
        @if($bulan || $status)
        <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" wire:click="resetFilter">
            Reset Filter
        </button>
        @endif
    </div>
</div>
@endforelse

@if($listPresensi->hasPages())
<div class="mt-3">
    {{ $listPresensi->links() }}
</div>
@endif
