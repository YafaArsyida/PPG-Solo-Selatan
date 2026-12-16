<div class="row g-3">
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex align-items-start gap-3">
                    <div class="avatar-initial flex-shrink-0" style="height: 52px; width: 52px; font-size: 1.25rem;">
                        {{ strtoupper(substr($generus->nama_generus, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h5 class="fw-bold mb-1">{{ $generus->nama_generus }}</h5>
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
                                <i class="ri-group-line me-1"></i>
                                {{ optional($generus->ms_kelompok)->nama_kelompok ?? '-' }}
                            </span>
                            <span class="badge bg-light text-body border rounded-pill px-3 py-2">
                                <i class="ri-map-pin-line me-1"></i>
                                {{ optional(optional($generus->ms_kelompok)->ms_desa)->nama_desa ?? '-' }}
                            </span>
                        </div>
                        <div class="text-muted fs-13">
                            Selamat datang di portal pribadi TemanGenerus.
                        </div>
                    </div>
                </div>

                <div class="row g-2 mt-3 pt-3 border-top">
                    <div class="col-6">
                        <div class="text-muted fs-12 mb-1">Username</div>
                        <div class="fw-semibold font-monospace">{{ $user->username ?? '-' }}</div>
                    </div>
                    <div class="col-6">
                        <div class="text-muted fs-12 mb-1">Status Akun</div>
                        <span class="badge {{ $user->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill px-3 py-2">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="avatar-sm mx-auto mb-2">
                    <div class="avatar-title bg-success-subtle text-success rounded-circle">
                        <i class="ri-checkbox-circle-line"></i>
                    </div>
                </div>
                <h4 class="fw-bold mb-0">{{ number_format($totalHadir, 0, ',', '.') }}</h4>
                <div class="text-muted fs-12 mt-1">Total Hadir</div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="avatar-sm mx-auto mb-2">
                    <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                        <i class="ri-calendar-check-line"></i>
                    </div>
                </div>
                <h4 class="fw-bold mb-0">{{ number_format($hadirBulanIni, 0, ',', '.') }}</h4>
                <div class="text-muted fs-12 mt-1">Hadir Bulan Ini</div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body p-3 text-center">
                <div class="avatar-sm mx-auto mb-2">
                    <div class="avatar-title bg-info-subtle text-info rounded-circle">
                        <i class="ri-file-list-3-line"></i>
                    </div>
                </div>
                <h4 class="fw-bold mb-0">{{ number_format($totalPresensi, 0, ',', '.') }}</h4>
                <div class="text-muted fs-12 mt-1">Total Catatan</div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="row g-2">
            <div class="col-6">
                <a href="{{ route('generus.riwayat') }}"
                    class="card border-0 shadow-sm rounded-4 h-100 text-decoration-none">
                    <div class="card-body p-3 d-flex align-items-center gap-2">
                        <div class="avatar-xs flex-shrink-0">
                            <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                <i class="ri-history-line"></i>
                            </div>
                        </div>
                        <span class="fw-semibold text-dark fs-13">Riwayat Presensi</span>
                    </div>
                </a>
            </div>
            <div class="col-6">
                <a href="{{ route('generus.scan') }}"
                    class="card border-0 shadow-sm rounded-4 h-100 text-decoration-none">
                    <div class="card-body p-3 d-flex align-items-center gap-2">
                        <div class="avatar-xs flex-shrink-0">
                            <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                                <i class="ri-qr-scan-2-line"></i>
                            </div>
                        </div>
                        <span class="fw-semibold text-dark fs-13">Scan Presensi</span>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 p-3 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-1">Presensi Terbaru</h6>
                    <small class="text-muted">Beberapa catatan kehadiran terakhir Anda</small>
                </div>
                <a href="{{ route('generus.riwayat') }}" class="btn btn-light border btn-sm rounded-pill px-3">
                    Lihat Semua
                </a>
            </div>
            <div class="card-body p-0">
                @forelse($riwayatTerbaru as $presensi)
                @php
                    $statusClass = match ($presensi->status_hadir) {
                        'hadir' => 'success',
                        'izin' => 'warning',
                        default => 'danger',
                    };
                    $namaKegiatan = optional($presensi->ms_kegiatan_generus)->nama_kegiatan ?? 'Kegiatan';
                @endphp
                <a href="{{ route('generus.riwayat.detail', $presensi->presensi_kegiatan_generus_id) }}"
                    class="d-flex align-items-start gap-3 p-3 border-top text-decoration-none text-body">
                    <div class="avatar-xs flex-shrink-0 mt-1">
                        <div class="avatar-title bg-{{ $statusClass }}-subtle text-{{ $statusClass }} rounded-circle">
                            <i class="ri-calendar-check-line"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold text-truncate">{{ $namaKegiatan }}</div>
                        <div class="text-muted fs-12 mt-1">
                            {{ $presensi->tanggal_presensi ? \Carbon\Carbon::parse($presensi->tanggal_presensi)->translatedFormat('d M Y') : '-' }}
                            @if($presensi->waktu_hadir)
                            &middot; {{ \Carbon\Carbon::parse($presensi->waktu_hadir)->format('H:i') }}
                            @endif
                        </div>
                    </div>
                    <span class="badge bg-{{ $statusClass }}-subtle text-{{ $statusClass }} rounded-pill px-3 py-2 flex-shrink-0">
                        {{ ucfirst($presensi->status_hadir) }}
                    </span>
                </a>
                @empty
                <div class="text-center py-4 px-3">
                    <div class="avatar-md mx-auto mb-2">
                        <div class="avatar-title bg-light text-muted rounded-circle">
                            <i class="ri-calendar-close-line fs-4"></i>
                        </div>
                    </div>
                    <div class="fw-semibold mb-1">Belum ada presensi</div>
                    <div class="text-muted fs-13">Catatan kehadiran akan tampil di sini.</div>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
