@extends('GENERUS.v_template')

@section('title', 'Validasi QR Kegiatan')

@section('content')
<div class="d-flex align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-1">QR Kegiatan</h5>
        <div class="text-muted fs-13">Informasi kegiatan dari QR yang dipindai.</div>
    </div>
    <a href="{{ route('generus.scan') }}" class="btn btn-light border rounded-pill px-3">
        Kembali
    </a>
</div>

@if ($kegiatan)
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="avatar-sm flex-shrink-0">
                    <div class="avatar-title bg-success-subtle text-success rounded-circle">
                        <i class="ri-checkbox-circle-line fs-18"></i>
                    </div>
                </div>
                <div>
                    <div class="text-muted fs-13">QR Valid</div>
                    <h5 class="fw-bold mb-0">{{ $kegiatan->nama_kegiatan }}</h5>
                </div>
            </div>

            <div class="border-top pt-3">
                <div class="row g-3">
                    <div class="col-12">
                        <div class="text-muted fs-13 mb-1">Jadwal</div>
                        <div class="fw-medium text-dark">
                            @if ($kegiatan->tipe_kegiatan === 'rutin')
                                {{ $kegiatan->hari_label ?: '-' }}
                                @if ($kegiatan->waktu)
                                    &middot; {{ $kegiatan->waktu }}
                                @endif
                            @elseif ($kegiatan->tipe_kegiatan === 'khusus')
                                @foreach ($kegiatan->jadwal_khusus ?? [] as $jadwal)
                                    <div>
                                        @if (! empty($jadwal['tanggal']))
                                            {{ \App\Http\Controllers\HelperController::formatTanggalIndonesia($jadwal['tanggal'], 'd F Y') }}
                                        @else
                                            -
                                        @endif
                                        @if (! empty($jadwal['waktu']))
                                            &middot; {{ $jadwal['waktu'] }}
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                {{ $kegiatan->tanggal
                                    ? \App\Http\Controllers\HelperController::formatTanggalIndonesia($kegiatan->tanggal, 'd F Y')
                                    : '-' }}
                                @if ($kegiatan->waktu)
                                    &middot; {{ $kegiatan->waktu }}
                                @endif
                            @endif
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="text-muted fs-13 mb-1">Lokasi</div>
                        <div class="fw-medium text-dark">{{ $kegiatan->lokasi_final['tempat'] ?? '-' }}</div>
                        @if (! empty($kegiatan->lokasi_final['alamat']))
                            <div class="text-muted fs-13">{{ $kegiatan->lokasi_final['alamat'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="alert alert-info border-0 rounded-4 fs-13 mb-0">
        <i class="ri-information-line me-1"></i>
        Pemindaian QR belum mencatat kehadiran. Pencatatan presensi QR akan tersedia pada tahap berikutnya.
    </div>
@else
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body text-center p-4 p-md-5">
            <div class="avatar-xl mx-auto mb-3">
                <div class="avatar-title {{ $isExpired ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger' }} rounded-circle">
                    <i class="ri-{{ $isExpired ? 'time-line' : 'error-warning-line' }}" style="font-size: 3rem;"></i>
                </div>
            </div>
            <h5 class="fw-bold mb-2">
                {{ $isExpired ? 'QR Kedaluwarsa' : 'QR Tidak Valid' }}
            </h5>
            <p class="text-muted fs-13 mb-3 mx-auto" style="max-width: 420px;">
                {{ $errorMessage }}
            </p>
            <a href="{{ route('generus.dashboard') }}" class="btn btn-primary rounded-pill px-3">
                Kembali ke Beranda
            </a>
        </div>
    </div>
@endif
@endsection
