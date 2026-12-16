<?php

namespace App\Providers;

use App\Http\Livewire\Parameter\FilterKegiatan;
use App\Http\Livewire\Parameter\PeriodeDesa;
use App\Http\Livewire\Parameter\PeriodeJenjangKelompokKurikulum;
use App\Http\Livewire\Parameter\PeriodeJenjangKurikulum;
use App\Http\Livewire\Sistem\AksesPengguna\Index as AksesPenggunaIndex;
use App\Http\Livewire\Sistem\Pengguna\Create as PenggunaCreate;
use App\Http\Livewire\Sistem\Pengguna\Delete as PenggunaDelete;
use App\Http\Livewire\Sistem\Pengguna\Detail as PenggunaDetail;
use App\Http\Livewire\Sistem\TemplatePesan\Create as TemplatePesanCreate;
use App\Http\Livewire\Sistem\TemplatePesan\Index as TemplatePesanIndex;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $guard = function ($component) {
            $class = get_class($component);
            $roles = null;

            $restrictedNamespaces = [
                'App\\Http\\Livewire\\TemanPengurus\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\GenerusPortal\\' => ['GENERUS'],
                'App\\Http\\Livewire\\Administrasi\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\AspekKurikulum\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\JenjangKurikulum\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\MateriKurikulum\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\PeriodeKurikulum\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\PenilaianKurikulum\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\MonitoringKurikulum\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\LaporanKegiatan\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\LaporanKehadiran\\' => ['SUPERADMIN', 'ADMIN'],
                'App\\Http\\Livewire\\Infaq\\' => ['SUPERADMIN', 'ADMIN'],
            ];

            foreach ($restrictedNamespaces as $namespace => $allowedRoles) {
                if (str_starts_with($class, $namespace)) {
                    $roles = $allowedRoles;
                    break;
                }
            }

            if ($roles === null) {
                $superAdminOnly = [
                    AksesPenggunaIndex::class,
                    PenggunaCreate::class,
                    PenggunaDelete::class,
                    PenggunaDetail::class,
                ];

                $adminOnly = [
                    TemplatePesanIndex::class,
                    TemplatePesanCreate::class,
                    FilterKegiatan::class,
                    PeriodeDesa::class,
                    PeriodeJenjangKurikulum::class,
                    PeriodeJenjangKelompokKurikulum::class,
                ];

                if (in_array($class, $superAdminOnly, true)) {
                    $roles = ['SUPERADMIN'];
                } elseif (in_array($class, $adminOnly, true)) {
                    $roles = ['SUPERADMIN', 'ADMIN'];
                }
            }

            if ($roles === null) {
                return;
            }

            $user = Auth::user();

            abort_unless(
                $user && in_array($user->peran, $roles, true),
                403,
                'Anda tidak memiliki akses ke modul ini.'
            );

            if (str_starts_with($class, 'App\\Http\\Livewire\\GenerusPortal\\')) {
                abort_unless((bool) $user->is_active, 403, 'Akun Anda tidak aktif.');
                abort_unless(
                    $user->generus()->exists(),
                    403,
                    'Akun belum terhubung ke data Generus.'
                );
            }
        };

        Livewire::listen('component.boot', $guard);
        Livewire::listen('component.hydrate', $guard);
    }
}
