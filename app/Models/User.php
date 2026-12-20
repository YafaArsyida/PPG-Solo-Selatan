<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ms_pengguna';

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'ms_pengguna_id'; // Ganti 'id' dengan nama kolom primary key yang sesuai

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nama',
        'username',
        'email',
        'telepon',
        'password',
        'peran',
        'ms_generus_id',
        'is_active',
        'current_session',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];


    public function isSuperAdmin(): bool
    {
        return $this->peran === 'SUPERADMIN';
    }

    public function isGenerus(): bool
    {
        return $this->peran === 'GENERUS';
    }

    public function generus()
    {
        return $this->belongsTo(Generus::class, 'ms_generus_id', 'ms_generus_id');
    }

    public function hasGenerusAccount(): bool
    {
        return !is_null($this->ms_generus_id);
    }

    public function isAdmin(): bool
    {
        return $this->peran === 'ADMIN';
    }

    public function isUser(): bool
    {
        return $this->peran === 'USER';
    }
    public function isAdminDaerah(): bool
    {
        return $this->ms_akses_pengguna->contains('scope_type', 'daerah');
    }

    public function hasDaerahAccess(): bool
    {
        return $this->isSuperAdmin() || $this->isAdminDaerah();
    }

    public function hasDesaAccess(): bool
    {
        return $this->hasDaerahAccess()
            || $this->ms_akses_pengguna->contains('scope_type', 'desa');
    }

    public function isKelompokOnly(): bool
    {
        return ! $this->hasDesaAccess()
            && $this->ms_akses_pengguna->contains('scope_type', 'kelompok');
    }

    public function canCreateDesa(): bool
    {
        return $this->hasDaerahAccess();
    }

    public function canDeleteDesa(): bool
    {
        return $this->hasDaerahAccess();
    }

    public function canEditDesa($desaId): bool
    {
        if (! $desaId) {
            return false;
        }

        if ($this->hasDaerahAccess()) {
            return true;
        }

        return $this->ms_akses_pengguna->contains(
            fn ($akses) => $akses->scope_type === 'desa' && (int) $akses->scope_id === (int) $desaId
        );
    }

    public function canCreateKelompok($desaId = null): bool
    {
        if ($this->hasDaerahAccess()) {
            return true;
        }

        if ($desaId !== null && $desaId !== '') {
            return $this->canEditDesa($desaId);
        }

        return $this->hasDesaAccess();
    }

    public function canEditKelompok($kelompok): bool
    {
        return $this->canManageKelompok($kelompok);
    }

    public function canDeleteKelompok($kelompok): bool
    {
        if ($this->hasDaerahAccess()) {
            return true;
        }

        $model = $kelompok instanceof Kelompok ? $kelompok : Kelompok::find($kelompok);

        if (! $model) {
            return false;
        }

        return $this->canEditDesa($model->ms_desa_id);
    }

    public function canManageKegiatan(KegiatanGenerus $kegiatan): bool
    {
        if ($this->hasDaerahAccess()) {
            return true;
        }

        if ($kegiatan->scope === 'desa') {
            return $this->canEditDesa($kegiatan->ms_desa_id);
        }

        if ($kegiatan->scope === 'kelompok') {
            return $this->canEditKelompok($kegiatan->ms_kelompok_id);
        }

        return false;
    }

    public function allowedKegiatanScopes(): array
    {
        if ($this->hasDaerahAccess()) {
            return ['daerah', 'desa', 'kelompok'];
        }

        if ($this->hasDesaAccess()) {
            return ['desa', 'kelompok'];
        }

        if ($this->isKelompokOnly()) {
            return ['kelompok'];
        }

        return [];
    }

    public function ms_akses_pengguna()
    {
        return $this->hasMany(AksesPengguna::class, 'ms_pengguna_id', 'ms_pengguna_id');
    }

    public function aksesDesa()
    {
        return $this->ms_akses_pengguna()->where('scope_type', 'desa');
    }

    public function aksesKelompok()
    {
        return $this->ms_akses_pengguna()->where('scope_type', 'kelompok');
    }

    public function aksesDaerah()
    {
        return $this->ms_akses_pengguna()->where('scope_type', 'daerah');
    }

    public function canManageKelompok($kelompok): bool
    {
        if ($this->hasDaerahAccess()) {
            return true;
        }

        $model = $kelompok instanceof Kelompok ? $kelompok : Kelompok::find($kelompok);

        if (! $model) {
            return false;
        }

        $kelompokId = (int) $model->ms_kelompok_id;

        if ($this->ms_akses_pengguna->contains(
            fn ($akses) => $akses->scope_type === 'kelompok' && (int) $akses->scope_id === $kelompokId
        )) {
            return true;
        }

        return $this->canEditDesa($model->ms_desa_id);
    }
}
