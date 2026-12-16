@extends('GENERUS.v_template')

@section('title', 'Scan Presensi')

@section('content')
<div class="d-flex align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-1">Scan Presensi</h5>
        <div class="text-muted fs-13">Pindai QR kegiatan untuk mencatat kehadiran.</div>
    </div>
    <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2">Segera Hadir</span>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body text-center p-4 p-md-5">
        <div class="avatar-xl mx-auto mb-3">
            <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                <i class="ri-qr-scan-2-line" style="font-size: 3rem;"></i>
            </div>
        </div>
        <h5 class="fw-bold mb-2">Pemindaian QR belum tersedia</h5>
        <p class="text-muted fs-13 mb-3 mx-auto" style="max-width: 420px;">
            Fitur scan QR akan tersedia pada tahap berikutnya. Untuk saat ini, kehadiran dicatat oleh
            pengurus melalui presensi manual atau kartu.
        </p>
        <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
            <a href="{{ route('generus.riwayat') }}" class="btn btn-primary rounded-pill px-3">
                <i class="ri-history-line me-1"></i>Lihat Riwayat Presensi
            </a>
            <a href="{{ route('generus.dashboard') }}" class="btn btn-light border rounded-pill px-3">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</div>

<div class="alert alert-light border rounded-4 mb-0 fs-13">
    <i class="ri-information-line me-1"></i>
    Tidak perlu mengunggah foto atau memberikan izin kamera pada halaman ini.
</div>
@endsection
