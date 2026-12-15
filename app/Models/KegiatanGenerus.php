<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class KegiatanGenerus extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'ms_kegiatan_generus'; // Nama tabel
    protected $primaryKey = 'ms_kegiatan_generus_id'; // Nama kolom primary key

    protected $fillable = [
        'scope',
        'token',
        'ms_daerah_id',
        'ms_desa_id', //di isi ketika khusus acara desa
        'ms_kelompok_id', //di isi ketika khusus acara kelmpok
        'nama_kegiatan',
        'jenjang',
        'tempat',
        'alamat',
        'peta',
        'tanggal',
        'waktu',
        'status',

        'tipe_kegiatan',     // ENUM('rutin','sekali', 'khusus')
        'hari_rutin',
        'jadwal_khusus',

        'deskripsi',
    ];

    protected $casts = [
        'hari_rutin' => 'array',
        'jadwal_khusus' => 'array',
    ];

    public function getHariLabelAttribute()
    {
        if ($this->tipe_kegiatan !== 'rutin' || empty($this->hari_rutin)) {
            return null;
        }

        $map = [
            'senin'  => 'Senin',
            'selasa' => 'Selasa',
            'rabu'   => 'Rabu',
            'kamis'  => 'Kamis',
            'jumat'  => 'Jumat',
            'sabtu'  => 'Sabtu',
            'minggu' => 'Minggu',
        ];

        $labels = collect($this->hari_rutin)
            ->map(fn($h) => $map[$h] ?? ucfirst($h))
            ->implode(', ');

        return $labels;
    }

    public function getJadwalKhususLabelAttribute()
    {
        if (empty($this->jadwal_khusus)) {
            return null;
        }

        return collect($this->jadwal_khusus)
            ->map(function ($jadwal) {
                return \Carbon\Carbon::parse($jadwal['tanggal'])->translatedFormat('d M Y')
                    . ' ' . $jadwal['waktu'];
            })
            ->implode(', ');
    }

    protected static function booted()
    {
        static::creating(function ($kegiatan) {
            if (empty($kegiatan->token)) {
                $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                do {
                    $token = '';
                    for ($i = 0; $i < 8; $i++) {
                        $token .= $chars[random_int(0, strlen($chars) - 1)];
                    }
                    $kegiatan->token = $token;
                } while (self::where('token', $token)->exists());
            }
        });
    }

    public function ms_daerah()
    {
        return $this->belongsTo(Daerah::class, 'ms_daerah_id', 'ms_daerah_id');
    }

    /** 🔗 Relasi ke Desa */
    public function ms_desa()
    {
        return $this->belongsTo(Desa::class, 'ms_desa_id', 'ms_desa_id');
    }

    public function ms_kelompok()
    {
        return $this->belongsTo(Kelompok::class, 'ms_kelompok_id', 'ms_kelompok_id');
    }


    // Lokasi final
    public function getLokasiFinalAttribute(): array
    {
        // 1️⃣ Custom dari kegiatan
        if ($this->tempat || $this->alamat || $this->peta) {
            return [
                'tempat' => $this->tempat ?? '-',
                'alamat' => $this->alamat ?? '-',
                'peta' => $this->peta,
            ];
        }

        // 2️⃣ Scope kelompok
        if ($this->scope === 'kelompok' && $this->ms_kelompok) {
            return [
                'tempat' => $this->ms_kelompok->nama_masjid ?? '-',
                'alamat' => $this->ms_kelompok->alamat ?? '-',
                'peta' => $this->ms_kelompok->peta,
            ];
        }

        // 3️⃣ Scope desa
        if ($this->scope === 'desa' && $this->ms_desa) {
            return [
                'tempat' => $this->ms_desa->nama_masjid ?? '-',
                'alamat' => $this->ms_desa->alamat ?? '-',
                'peta' => $this->ms_desa->peta,
            ];
        }

        if ($this->scope === 'daerah' && $this->ms_daerah) {
            return [
                'tempat' => $this->ms_daerah->nama_masjid ?? '-',
                'alamat' => $this->ms_daerah->alamat ?? '-',
                'peta' => $this->ms_daerah->peta,
            ];
        }

        // Default fallback
        return [
            'tempat' => '-',
            'alamat' => '-',
            'peta'   => null,
        ];
    }

    public function presensi_kegiatan_generus()
    {
        return $this->hasMany(PresensiKegiatanGenerus::class, 'ms_kegiatan_generus_id');
    }

    public function targetPesertaQuery()
    {
        $query = Generus::query()
            ->sambung()
            ->with('ms_kelompok.ms_desa');

        // Scope kegiatan
        if ($this->scope === 'desa' && $this->ms_desa_id) {
            $query->whereHas('ms_kelompok', function ($q) {
                $q->where('ms_desa_id', $this->ms_desa_id);
            });
        }

        if ($this->scope === 'kelompok' && $this->ms_kelompok_id) {
            $query->where('ms_kelompok_id', $this->ms_kelompok_id);
        }

        // Jenjang usia
        if ($this->jenjang && $this->jenjang !== 'semua') {
            [$min, $max] = Generus::jenjangUsiaMap()[$this->jenjang] ?? [0, 100];

            $startDate = now()->subYears($max)->startOfDay();
            $endDate   = now()->subYears($min)->endOfDay();

            $query->whereBetween('tanggal_lahir', [$startDate, $endDate]);
        }

        return $query;
    }

    public function realisasiPesertaQuery()
    {
        return Generus::query()
            ->whereHas('presensi_kegiatan_generus', function ($query) {
                $query->where('ms_kegiatan_generus_id', $this->getKey());
            });
    }

    public function kehadiranPesertaQuery()
    {
        $query = Generus::query()
            ->with('ms_kelompok.ms_desa');

        // Scope kegiatan
        if ($this->scope === 'desa' && $this->ms_desa_id) {
            $query->whereHas('ms_kelompok', function ($q) {
                $q->where('ms_desa_id', $this->ms_desa_id);
            });
        }

        if ($this->scope === 'kelompok' && $this->ms_kelompok_id) {
            $query->where('ms_kelompok_id', $this->ms_kelompok_id);
        }

        // Jenjang usia
        if ($this->jenjang && $this->jenjang !== 'semua') {
            [$min, $max] = Generus::jenjangUsiaMap()[$this->jenjang] ?? [0, 100];

            $startDate = now()->subYears($max)->startOfDay();
            $endDate   = now()->subYears($min)->endOfDay();

            $query->whereBetween('tanggal_lahir', [$startDate, $endDate]);
        }

        return $query;
    }


    /**
     * Total target peserta sesuai scope + jenjang kegiatan
     */
    public function targetPeserta()
    {
        return $this->targetPesertaQuery()->count();
    }

    /**
     * Total hadir global
     */
    public function totalHadir()
    {
        return $this->presensi_kegiatan_generus()
            ->where('status_hadir', 'hadir')
            ->count();
    }

    /**
     * Total izin global
     */
    public function totalIzin()
    {
        return $this->presensi_kegiatan_generus()
            ->where('status_hadir', 'izin')
            ->count();
    }

    /**
     * Total alfa global
     * Alfa = target - (hadir + izin + sakit)
     */
    public function totalAlfa()
    {
        $target = $this->targetPeserta();

        $hadirIzinSakit = $this->presensi_kegiatan_generus()
            ->whereIn('status_hadir', ['hadir', 'izin', 'sakit'])
            ->count();

        return max(0, $target - $hadirIzinSakit);
    }

    /**
     * Presentase hadir global
     */
    public function presentaseHadir()
    {
        $target = $this->targetPeserta();
        if ($target == 0) return 0;

        return round(($this->totalHadir() / $target) * 100, 1);
    }

    /**
     * Presentase izin global
     */
    public function presentaseIzin()
    {
        $target = $this->targetPeserta();
        if ($target == 0) return 0;

        return round(($this->totalIzin() / $target) * 100, 1);
    }

    /**
     * Presentase alfa global
     */
    public function presentaseAlfa()
    {
        $target = $this->targetPeserta();
        if ($target == 0) return 0;

        return round(($this->totalAlfa() / $target) * 100, 1);
    }

    public function insightGlobal()
    {
        $p = $this->presentaseHadir();

        if ($p >= 85) return "🔥 Partisipasi Kegiatan sangat baik";
        if ($p >= 65) return "👍 Partisipasi Kegiatan cukup baik";
        if ($p >= 40) return "⚠️ Partisipasi Kegiatan rendah";
        return "🚨 Partisipasi Kegiatan sangat rendah, perlu evaluasi";
    }

    // INFAQ
    public function tr_infaq()
    {
        return $this->hasMany(TRInfaq::class, 'ms_kegiatan_generus_id');
    }
}
