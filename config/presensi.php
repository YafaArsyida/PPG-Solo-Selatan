<?php

return [
    'qr' => [
        'version' => 1,
        'ttl_rutin_months' => (int) env('PRESENSI_QR_TTL_RUTIN_MONTHS', 6),
        'force_https' => (bool) env('PRESENSI_QR_FORCE_HTTPS', true),
    ],
];
