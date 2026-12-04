<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Desa extends Model
{
    use HasFactory;

    use SoftDeletes;

    protected $table = 'ms_desa'; // Nama tabel
    protected $primaryKey = 'ms_desa_id'; // Nama kolom primary key

    protected $fillable = [
        'nama_desa',
        'nama_masjid',
        'alamat',
        'peta',
        'deskripsi',
    ];

    public function ms_pengguna()
    {
        return $this->belongsToMany(User::class, 'ms_akses_pengguna', 'ms_desa_id', 'ms_pengguna_id')
            ->withTimestamps();
    }
    // Relasi baru
    public function ms_kelompok()
    {
        return $this->hasMany(Kelompok::class, 'ms_desa_id', 'ms_desa_id');
    }
    public function ms_kegiatan()
    {
        return $this->hasMany(KegiatanGenerus::class, 'ms_desa_id', 'ms_desa_id');
    }

    /**
     * Batasi daftar desa sesuai akses pengguna (daerah/desa/kelompok).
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
                    $q->orWhereIn('ms_desa_id', Kelompok::query()
                        ->where('ms_kelompok_id', $a->scope_id)
                        ->select('ms_desa_id'));
                    $hasCondition = true;
                }
            }

            if (! $hasCondition) {
                $q->whereRaw('1 = 0');
            }
        });
    }
}
