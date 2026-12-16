<div class="d-flex align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-1">Profil Saya</h5>
        <div class="text-muted fs-13">Data Generus dan informasi akun Anda.</div>
    </div>
    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">Read Only</span>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body p-3 p-md-4 text-center">
        <div class="avatar-initial mx-auto mb-3" style="height: 72px; width: 72px; font-size: 1.75rem;">
            {{ strtoupper(substr($generus->nama_generus, 0, 1)) }}
        </div>
        <h5 class="fw-bold mb-1">{{ $generus->nama_generus }}</h5>
        <div class="text-muted fs-13 font-monospace">{{ $user->username ?? '-' }}</div>
        <div class="mt-2">
            <span class="badge {{ $user->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill px-3 py-2">
                <i class="ri-shield-check-line me-1"></i>
                Akun {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-0 p-3">
        <h6 class="fw-bold mb-0">Data Generus</h6>
    </div>
    <div class="card-body p-0">
        <div class="d-flex justify-content-between gap-3 px-3 py-3 border-top">
            <span class="text-muted fs-13">Nama Lengkap</span>
            <span class="fw-semibold fs-13 text-end">{{ $generus->nama_generus }}</span>
        </div>
        <div class="d-flex justify-content-between gap-3 px-3 py-3 border-top">
            <span class="text-muted fs-13">Kelompok</span>
            <span class="fw-semibold fs-13 text-end">{{ optional($generus->ms_kelompok)->nama_kelompok ?? '-' }}</span>
        </div>
        <div class="d-flex justify-content-between gap-3 px-3 py-3 border-top">
            <span class="text-muted fs-13">Desa</span>
            <span class="fw-semibold fs-13 text-end">
                {{ optional(optional($generus->ms_kelompok)->ms_desa)->nama_desa ?? '-' }}
            </span>
        </div>
        <div class="d-flex justify-content-between gap-3 px-3 py-3 border-top">
            <span class="text-muted fs-13">Nomor Telepon</span>
            <span class="fw-semibold fs-13 text-end">{{ $generus->nomor_telepon ?: '-' }}</span>
        </div>
        <div class="d-flex justify-content-between gap-3 px-3 py-3 border-top">
            <span class="text-muted fs-13">Status Generus</span>
            <span class="fw-semibold fs-13 text-end">
                {{ $generus->status_generus ? ucwords(str_replace('_', ' ', $generus->status_generus)) : '-' }}
            </span>
        </div>
        <div class="d-flex justify-content-between gap-3 px-3 py-3 border-top">
            <span class="text-muted fs-13">Username</span>
            <span class="fw-semibold fs-13 text-end font-monospace">{{ $user->username ?? '-' }}</span>
        </div>
    </div>
</div>

<div class="alert alert-light border rounded-4 mt-3 mb-0 fs-13">
    <i class="ri-information-line me-1"></i>
    Perubahan data profil dilakukan oleh admin. Hubungi pengurus jika ada data yang perlu diperbarui.
</div>
