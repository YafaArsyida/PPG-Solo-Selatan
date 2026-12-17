@extends('GENERUS.v_template')

@section('title', 'Scan Presensi')

@section('content')
<style>
    .qr-reader-wrap {
        margin: 0 auto;
        max-width: 440px;
    }

    .qr-reader,
    .qr-reader-placeholder {
        background-color: #0f172a;
        border-radius: 1rem;
        min-height: 260px;
        overflow: hidden;
        width: 100%;
    }

    .qr-reader video {
        border-radius: 1rem;
        object-fit: cover;
    }

    .qr-reader-placeholder {
        align-items: center;
        color: #cbd5e1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 1.5rem;
        text-align: center;
    }
</style>

@php
    $scanPath = parse_url(route('generus.scan.kegiatan', ['token' => 'token']), PHP_URL_PATH)
        ?? '/generus/scan/kegiatan';

    $originCandidates = [
        request()->getSchemeAndHttpHost(),
        url('/'),
        config('app.url'),
    ];

    $allowedOrigins = collect($originCandidates)
        ->filter()
        ->flatMap(function ($candidate) {
            $parts = parse_url($candidate);

            if (empty($parts['scheme']) || empty($parts['host'])) {
                return [];
            }

            $host = $parts['host'];
            $port = isset($parts['port']) ? ':'.$parts['port'] : '';

            return [
                'https://'.$host.$port,
                'http://'.$host.$port,
            ];
        })
        ->unique()
        ->implode(',');
@endphp

<div class="d-flex align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-1">Scan Presensi</h5>
        <div class="text-muted fs-13">Pindai QR kegiatan untuk mencatat kehadiran Anda.</div>
    </div>
    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
        <i class="ri-qr-scan-2-line me-1"></i>QR
    </span>
</div>

<div id="qr-scanner-app"
    data-scan-url="{{ route('generus.scan.qr') }}"
    data-scan-path="{{ $scanPath }}"
    data-allowed-origins="{{ $allowedOrigins }}"
    data-csrf="{{ csrf_token() }}">

    <div id="qr-https-warning" class="alert alert-warning border-0 rounded-4 fs-13 d-none">
        <i class="ri-shield-keyhole-line me-1"></i>
        Aplikasi harus diakses melalui HTTPS agar kamera dapat digunakan. Silakan buka halaman ini
        menggunakan alamat <strong>https://</strong>.
    </div>

    <div id="qr-browser-warning" class="alert alert-danger border-0 rounded-4 fs-13 d-none">
        <i class="ri-error-warning-line me-1"></i>
        Browser ini tidak mendukung akses kamera. Gunakan browser modern seperti Chrome, Safari, atau
        Firefox terbaru.
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-3 p-md-4">
            <div class="qr-reader-wrap mb-3">
                <div id="qr-reader-placeholder" class="qr-reader-placeholder">
                    <i class="ri-qr-scan-2-line mb-2" style="font-size: 2.5rem;"></i>
                    <div class="fw-semibold">Kamera belum aktif</div>
                    <div class="fs-12">Tekan tombol Mulai Scan untuk memindai QR kegiatan.</div>
                </div>
                <div id="qr-reader" class="qr-reader d-none"></div>
            </div>

            <div id="qr-scanning-indicator" class="text-center text-muted fs-13 mb-3 d-none">
                <span class="spinner-border spinner-border-sm text-primary me-2" role="status"
                    aria-hidden="true"></span>
                Arahkan kamera ke QR kegiatan...
            </div>

            <div id="qr-result-error" class="alert alert-danger border-0 rounded-4 fs-13 mb-3 d-none"
                role="alert">
                <i class="ri-error-warning-line me-1"></i>
                <span id="qr-result-error-message"></span>
            </div>

            <div id="qr-success-card" class="border rounded-4 p-3 mb-3 d-none">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="avatar-sm flex-shrink-0">
                        <div class="avatar-title bg-success-subtle text-success rounded-circle">
                            <i class="ri-checkbox-circle-line fs-18"></i>
                        </div>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0">Presensi Berhasil</h6>
                        <div class="text-muted fs-12">Kehadiran Anda telah tercatat.</div>
                    </div>
                </div>

                <div class="border-top pt-2">
                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                        <span class="text-muted fs-13">Kegiatan</span>
                        <span id="qr-result-nama" class="fw-semibold fs-13 text-end">-</span>
                    </div>
                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                        <span class="text-muted fs-13">Tanggal</span>
                        <span id="qr-result-tanggal" class="fw-semibold fs-13 text-end">-</span>
                    </div>
                    <div class="d-flex justify-content-between gap-3 py-2 border-bottom">
                        <span class="text-muted fs-13">Waktu Hadir</span>
                        <span id="qr-result-waktu" class="fw-semibold fs-13 text-end">-</span>
                    </div>
                    <div class="d-flex justify-content-between gap-3 py-2">
                        <span class="text-muted fs-13">Metode</span>
                        <span id="qr-result-verifikasi" class="fw-semibold fs-13 text-end">QR</span>
                    </div>
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2 mt-3">
                    <a href="{{ route('generus.dashboard') }}" class="btn btn-primary rounded-pill px-3">
                        <i class="ri-home-5-line me-1"></i>Dashboard
                    </a>
                    <a href="{{ route('generus.riwayat') }}"
                        class="btn btn-light border rounded-pill px-3">
                        <i class="ri-history-line me-1"></i>Riwayat Presensi
                    </a>
                </div>
            </div>

            <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                <button id="qr-start-btn" type="button" class="btn btn-primary rounded-pill px-4">
                    <i class="ri-camera-line me-1"></i>Mulai Scan
                </button>
                <button id="qr-stop-btn" type="button"
                    class="btn btn-light border rounded-pill px-4 d-none">
                    <i class="ri-stop-circle-line me-1"></i>Hentikan
                </button>
                <button id="qr-rescan-btn" type="button"
                    class="btn btn-primary rounded-pill px-4 d-none">
                    <i class="ri-refresh-line me-1"></i>Scan Ulang
                </button>
            </div>
        </div>
    </div>

    <div class="alert alert-light border rounded-4 mb-0 fs-13">
        <div class="fw-semibold mb-1"><i class="ri-information-line me-1"></i>Panduan</div>
        <ul class="mb-0 ps-3">
            <li>Pastikan izin kamera diizinkan pada browser.</li>
            <li>Arahkan kamera belakang ke QR kegiatan yang ditampilkan pengurus.</li>
            <li>Pastikan Anda sudah login dengan akun Generus yang terdaftar sebagai peserta.</li>
            <li>Kamera akan berhenti otomatis setelah QR terbaca atau saat Anda menekan Hentikan.</li>
        </ul>
    </div>
</div>

<script src="{{ asset('assets/js/html5-qrcode.min.js') }}"></script>
<script src="{{ asset('assets/js/generus-qr-scanner.js') }}"></script>
@endsection
