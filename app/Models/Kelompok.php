<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kelompok extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'ms_kelompok';
    protected $primaryKey = 'ms_kelompok_id';
    protected $fillable = [
        'ms_desa_id',
        'nama_kelompok',
        'nama_masjid',
        'alamat',
        'peta',
        'deskripsi',
    ];

    public function setNamaKelompokAttribute($value): void
    {
        $this->attributes['nama_kelompok'] = mb_strtoupper((string) $value);
    }

    public function ms_generus()
    {
        return $this->hasMany(Generus::class, 'ms_kelompok_id', 'ms_kelompok_id');
    }

    public function jumlah_generus()
    {
        return $this->ms_generus()->count();
    }

    public function ms_desa()
    {
        return $this->belongsTo(Desa::class, 'ms_desa_id', 'ms_desa_id');
    }

    public function ms_kegiatan()
    {
        return $this->hasMany(KegiatanGenerus::class, 'ms_kelompok_id', 'ms_kelompok_id');
    }

    /**
     * Batasi daftar kelompok sesuai akses pengguna (daerah/desa/kelompok).
     */
    public function scopeAccessibleBy($query, ?User $user = null)
    {
        $user = $user ?: auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isSuperAdmin()) {
            return $query;
        }

        $akses = $user->ms_akses_pengguna;

        if ($akses->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        if ($akses->contains('scope_type', 'daerah')) {
            return $query;
        }

        return $query->where(function ($q) use ($akses) {
            $hasCondition = false;

            foreach ($akses as $a) {
                if ($a->scope_type === 'desa') {
                    $q->orWhere('ms_desa_id', $a->scope_id);
                    $hasCondition = true;
                } elseif ($a->scope_type === 'kelompok') {
                    $q->orWhere('ms_kelompok_id', $a->scope_id);
                    $hasCondition = true;
                }
            }

            if (! $hasCondition) {
                $q->whereRaw('1 = 0');
            }
        });
    }
}
