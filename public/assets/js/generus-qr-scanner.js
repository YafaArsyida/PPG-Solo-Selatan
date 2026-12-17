(function () {
    'use strict';

    var root = document.getElementById('qr-scanner-app');

    if (!root) {
        return;
    }

    var scanUrl = root.getAttribute('data-scan-url') || '';
    var scanPath = (root.getAttribute('data-scan-path') || '/generus/scan/kegiatan').replace(/\/+$/, '');
    var allowedOrigins = (root.getAttribute('data-allowed-origins') || '')
        .split(',')
        .map(function (item) { return item.trim(); })
        .filter(function (item) { return item !== ''; });
    var csrfToken = root.getAttribute('data-csrf') || '';

    var readerEl = document.getElementById('qr-reader');
    var readerPlaceholder = document.getElementById('qr-reader-placeholder');
    var httpsWarning = document.getElementById('qr-https-warning');
    var browserWarning = document.getElementById('qr-browser-warning');
    var scanningIndicator = document.getElementById('qr-scanning-indicator');
    var errorBox = document.getElementById('qr-result-error');
    var errorMessageEl = document.getElementById('qr-result-error-message');
    var successCard = document.getElementById('qr-success-card');
    var startBtn = document.getElementById('qr-start-btn');
    var stopBtn = document.getElementById('qr-stop-btn');
    var rescanBtn = document.getElementById('qr-rescan-btn');

    if (!readerEl || !startBtn || !stopBtn || !rescanBtn) {
        return;
    }

    var scanner = null;
    var isScanning = false;
    var processing = false;
    var activeStream = null;

    function toggleReader(active) {
        if (readerEl) {
            readerEl.classList.toggle('d-none', !active);
        }
        if (readerPlaceholder) {
            readerPlaceholder.classList.toggle('d-none', active);
        }
    }

    function isSecureEnvironment() {
        if (window.isSecureContext) {
            return true;
        }

        var host = window.location.hostname;
        return window.location.protocol === 'https:'
            || host === 'localhost'
            || host === '127.0.0.1'
            || host === '::1';
    }

    function cameraApiAvailable() {
        return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
    }

    function showHttpsWarning() {
        if (httpsWarning) {
            httpsWarning.classList.remove('d-none');
        }
    }

    function showBrowserWarning() {
        if (browserWarning) {
            browserWarning.classList.remove('d-none');
        }
    }

    function hideResultMessages() {
        if (errorBox) {
            errorBox.classList.add('d-none');
        }
        if (errorMessageEl) {
            errorMessageEl.textContent = '';
        }
        if (successCard) {
            successCard.classList.add('d-none');
        }
    }

    function showError(message) {
        if (successCard) {
            successCard.classList.add('d-none');
        }
        if (errorMessageEl) {
            errorMessageEl.textContent = message;
        }
        if (errorBox) {
            errorBox.classList.remove('d-none');
        }
    }

    function setBusyState(state) {
        if (state === 'scanning') {
            startBtn.classList.add('d-none');
            rescanBtn.classList.add('d-none');
            stopBtn.classList.remove('d-none');
            if (scanningIndicator) {
                scanningIndicator.classList.remove('d-none');
            }
            return;
        }

        if (state === 'result') {
            startBtn.classList.add('d-none');
            stopBtn.classList.add('d-none');
            rescanBtn.classList.remove('d-none');
            if (scanningIndicator) {
                scanningIndicator.classList.add('d-none');
            }
            return;
        }

        startBtn.classList.remove('d-none');
        stopBtn.classList.add('d-none');
        rescanBtn.classList.add('d-none');
        if (scanningIndicator) {
            scanningIndicator.classList.add('d-none');
        }
    }

    function formatDate(dateString) {
        if (!dateString) {
            return '-';
        }

        var parts = String(dateString).split('-');

        if (parts.length !== 3) {
            return dateString;
        }

        var bulan = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        var monthIndex = parseInt(parts[1], 10) - 1;

        if (monthIndex < 0 || monthIndex > 11) {
            return dateString;
        }

        return parseInt(parts[2], 10) + ' ' + bulan[monthIndex] + ' ' + parts[0];
    }

    function showSuccess(data) {
        hideResultMessages();

        if (!successCard) {
            return;
        }

        var namaEl = document.getElementById('qr-result-nama');
        var tanggalEl = document.getElementById('qr-result-tanggal');
        var waktuEl = document.getElementById('qr-result-waktu');
        var verifikasiEl = document.getElementById('qr-result-verifikasi');

        if (namaEl) {
            namaEl.textContent = data.nama_kegiatan || '-';
        }
        if (tanggalEl) {
            tanggalEl.textContent = formatDate(data.tanggal_presensi);
        }
        if (waktuEl) {
            waktuEl.textContent = data.waktu_hadir || '-';
        }
        if (verifikasiEl) {
            verifikasiEl.textContent = String(data.verifikasi || 'qr').toUpperCase();
        }

        successCard.classList.remove('d-none');
    }

    function stopActiveVideoTracks() {
        if (activeStream) {
            activeStream.getTracks().forEach(function (track) {
                track.stop();
            });
            activeStream = null;
        }

        var videos = readerEl.querySelectorAll('video');

        videos.forEach(function (video) {
            if (video.srcObject && typeof video.srcObject.getTracks === 'function') {
                video.srcObject.getTracks().forEach(function (track) {
                    track.stop();
                });
            }
        });
    }

    function stopScanner(clearElement) {
        var stopPromise = Promise.resolve();

        if (scanner && isScanning) {
            stopPromise = scanner.stop().catch(function () {
                return null;
            });
        }

        return stopPromise.then(function () {
            isScanning = false;
            stopActiveVideoTracks();
            toggleReader(false);

            if (clearElement !== false && scanner) {
                try {
                    scanner.clear();
                } catch (e) {
                    // ignore clear errors
                }
                scanner = null;
            }
        });
    }

    function handleCameraError(error) {
        var name = String((error && (error.name || error)) || '');

        if (/NotAllowed|Permission|denied/i.test(name)) {
            showError('Izin kamera ditolak. Aktifkan izin kamera pada browser lalu coba lagi.');
        } else if (/NotFound|DevicesNotFound|no camera|Requested device not found/i.test(name)) {
            showError('Kamera tidak tersedia pada perangkat ini.');
        } else if (/NotReadable|TrackStart|in use|Could not start/i.test(name)) {
            showError('Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.');
        } else if (/NotSupported|OverconstrainedError/i.test(name)) {
            showError('Browser atau perangkat ini tidak mendukung kamera yang diminta.');
        } else {
            showError('Kamera tidak dapat diakses. Periksa izin kamera dan coba lagi.');
        }
    }

    function submitToken(token) {
        fetch(scanUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ token: token })
        })
            .then(function (response) {
                return response.json()
                    .catch(function () { return null; })
                    .then(function (data) {
                        return { response: response, data: data };
                    });
            })
            .then(function (result) {
                var response = result.response;
                var data = result.data;

                if (response.status === 419) {
                    showError('Sesi Anda telah berakhir. Muat ulang halaman lalu coba lagi.');
                    return;
                }

                if (!response.ok || !data || data.status !== 'success') {
                    var message = (data && data.message)
                        ? data.message
                        : 'Presensi gagal. Silakan coba lagi.';
                    showError(message);
                    return;
                }

                showSuccess(data.data || {});
            })
            .catch(function () {
                showError('Koneksi bermasalah. Periksa jaringan Anda lalu coba lagi.');
            })
            .then(function () {
                processing = false;
                setBusyState('result');
            });
    }

    function extractToken(decodedText) {
        var text = String(decodedText || '').trim();

        if (text === '') {
            return { error: 'QR tidak valid. Pastikan Anda memindai QR kegiatan TemanGenerus.' };
        }

        var parsedUrl;

        try {
            parsedUrl = new URL(text);
        } catch (e) {
            return { error: 'QR tidak valid. Pastikan Anda memindai QR kegiatan TemanGenerus.' };
        }

        if (parsedUrl.protocol !== 'http:' && parsedUrl.protocol !== 'https:') {
            return { error: 'QR tidak valid. Pastikan Anda memindai QR kegiatan TemanGenerus.' };
        }

        if (allowedOrigins.indexOf(parsedUrl.origin) === -1) {
            return { error: 'QR tidak valid. QR bukan berasal dari aplikasi ini.' };
        }

        var normalizedPath = parsedUrl.pathname.replace(/\/+$/, '');

        if (normalizedPath !== scanPath) {
            return { error: 'QR tidak valid. Tujuan QR bukan halaman presensi kegiatan.' };
        }

        var token = parsedUrl.searchParams.get('token');

        if (!token || token.trim() === '') {
            return { error: 'QR tidak valid. Token kegiatan tidak ditemukan.' };
        }

        return { token: token };
    }

    function handleDecodedText(decodedText) {
        var extracted = extractToken(decodedText);

        if (extracted.error) {
            showError(extracted.error);
            processing = false;
            setBusyState('result');
            return;
        }

        submitToken(extracted.token);
    }

    function onScanSuccess(decodedText) {
        if (processing) {
            return;
        }

        processing = true;

        stopScanner(true).then(function () {
            handleDecodedText(decodedText);
        });
    }

    function startScanner() {
        hideResultMessages();

        if (!isSecureEnvironment()) {
            showHttpsWarning();
            showError('Kamera hanya dapat digunakan melalui HTTPS.');
            return;
        }

        if (!cameraApiAvailable() || typeof Html5Qrcode === 'undefined') {
            showBrowserWarning();
            setBusyState('idle');
            return;
        }

        if (processing || isScanning) {
            return;
        }

        processing = false;
        setBusyState('scanning');
        toggleReader(true);

        if (!scanner) {
            scanner = new Html5Qrcode('qr-reader', { verbose: false });
        }

        scanner.start(
            { facingMode: 'environment' },
            {
                fps: 10,
                qrbox: function (viewfinderWidth, viewfinderHeight) {
                    var minSide = Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.7);
                    var size = Math.max(180, minSide);
                    return { width: size, height: size };
                },
                aspectRatio: 1.0,
                disableFlip: false
            },
            onScanSuccess,
            function () {
                // ignore per-frame decode errors
            }
        )
            .then(function () {
                isScanning = true;
            })
            .catch(function (error) {
                isScanning = false;
                stopActiveVideoTracks();
                toggleReader(false);

                if (scanner) {
                    try {
                        scanner.clear();
                    } catch (e) {
                        // ignore clear errors
                    }
                    scanner = null;
                }

                handleCameraError(error);
                setBusyState('idle');
            });
    }

    function stopScannerByUser() {
        processing = false;
        stopScanner(true).then(function () {
            setBusyState('idle');
        });
    }

    function rescanScanner() {
        processing = false;
        hideResultMessages();
        stopScanner(true).then(function () {
            setBusyState('idle');
            startScanner();
        });
    }

    startBtn.addEventListener('click', startScanner);
    stopBtn.addEventListener('click', stopScannerByUser);
    rescanBtn.addEventListener('click', rescanScanner);

    window.addEventListener('pagehide', function () {
        stopScanner(false);
    });

    window.addEventListener('beforeunload', function () {
        stopScanner(false);
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (!isSecureEnvironment()) {
            showHttpsWarning();
            startBtn.disabled = true;
            return;
        }

        if (!cameraApiAvailable() || typeof Html5Qrcode === 'undefined') {
            showBrowserWarning();
            startBtn.disabled = true;
        }
    });

    if (!isSecureEnvironment()) {
        showHttpsWarning();
        startBtn.disabled = true;
    } else if (!cameraApiAvailable() || typeof Html5Qrcode === 'undefined') {
        showBrowserWarning();
        startBtn.disabled = true;
    }
})();
