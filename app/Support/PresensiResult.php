<?php

namespace App\Support;

use App\Models\PresensiKegiatanGenerus;

class PresensiResult
{
    public function __construct(
        public string $status,
        public ?string $message = null,
        public ?PresensiKegiatanGenerus $presensi = null
    ) {
    }

    public static function created(PresensiKegiatanGenerus $presensi): self
    {
        return new self('created', 'Presensi berhasil dicatat.', $presensi);
    }

    public static function failed(string $status, string $message): self
    {
        return new self($status, $message);
    }

    public function isSuccess(): bool
    {
        return $this->status === 'created';
    }
}
