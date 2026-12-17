<?php

namespace Tests\Feature;

use App\Exports\KredensialGenerusExport;
use App\Http\Livewire\Administrasi\AkunGenerus\Create;
use App\Http\Livewire\Administrasi\AkunGenerus\Index;
use App\Http\Livewire\Administrasi\AkunGenerus\ResetPassword;
use App\Http\Livewire\Sistem\Pengguna\Create as PenggunaCreate;
use App\Http\Livewire\Sistem\Pengguna\Edit as PenggunaEdit;
use App\Models\Desa;
use App\Models\Generus;
use App\Models\Kelompok;
use App\Models\User;
use App\Services\GenerusAccountService;
use App\Services\UsernameGenerator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AkunGenerusPhase2Test extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(string $peran = 'ADMIN', array $access = [], array $overrides = []): User
    {
        $user = User::create(array_merge([
            'nama' => 'Admin Akun Test',
            'email' => 'admin.akun.'.Str::lower(Str::random(8)).'@example.test',
            'password' => 'secret-password',
            'peran' => $peran,
            'is_active' => true,
        ], $overrides));

        foreach ($access as [$scopeType, $scopeId]) {
            DB::table('ms_akses_pengguna')->insert([
                'ms_pengguna_id' => $user->ms_pengguna_id,
                'scope_type' => $scopeType,
                'scope_id' => $scopeId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $user->fresh();
    }

    private function makeDesa(string $name): Desa
    {
        return Desa::create(['nama_desa' => $name]);
    }

    private function makeKelompok(Desa $desa, string $name): Kelompok
    {
        return Kelompok::create([
            'ms_desa_id' => $desa->ms_desa_id,
            'nama_kelompok' => $name,
        ]);
    }

    private function makeGenerus(Kelompok $kelompok, string $name): Generus
    {
        return Generus::create([
            'ms_kelompok_id' => $kelompok->ms_kelompok_id,
            'nama_generus' => $name,
            'status_generus' => 'sambung',
        ]);
    }

    private function makeAccount(Generus $generus, string $username, string $password = 'old-password', bool $active = true): User
    {
        return User::create([
            'nama' => $username,
            'username' => $username,
            'email' => null,
            'password' => $password,
            'peran' => 'GENERUS',
            'ms_generus_id' => $generus->ms_generus_id,
            'is_active' => $active,
        ]);
    }

    public function test_akun_generus_page_is_restricted_to_admin_roles(): void
    {
        $desa = $this->makeDesa('Desa Akses');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Akses');
        $generus = $this->makeGenerus($kelompok, 'Generus Akses');

        $generusUser = $this->makeAccount($generus, 'GNR900100');
        $userBiasa = $this->makeAdmin('USER');
        $admin = $this->makeAdmin('ADMIN');

        $this->get(route('administrasi.akun-generus'))
            ->assertRedirect(route('login.index'));

        $this->actingAs($generusUser)
            ->get(route('administrasi.akun-generus'))
            ->assertForbidden();

        $this->actingAs($userBiasa)
            ->get(route('administrasi.akun-generus'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('administrasi.akun-generus'))
            ->assertOk();
    }

    public function test_statistik_dan_filter_mengikuti_akses_data(): void
    {
        $desaA1 = $this->makeDesa('Desa A1');
        $desaA2 = $this->makeDesa('Desa A2');
        $desaB = $this->makeDesa('Desa B');

        $kelompokA1 = $this->makeKelompok($desaA1, 'Kelompok A1');
        $kelompokA2 = $this->makeKelompok($desaA2, 'Kelompok A2');
        $kelompokB = $this->makeKelompok($desaB, 'Kelompok B');

        $generusA1 = $this->makeGenerus($kelompokA1, 'Generus A1');
        $generusA2 = $this->makeGenerus($kelompokA2, 'Generus A2');
        $this->makeGenerus($kelompokB, 'Generus B');

        $this->makeAccount($generusA1, 'GNR900101');

        $admin = $this->makeAdmin('ADMIN', [
            ['kelompok', $kelompokA1->ms_kelompok_id],
            ['kelompok', $kelompokA2->ms_kelompok_id],
        ]);
        $this->actingAs($admin);

        $component = Livewire::test(Index::class)
            ->assertSet('selectedDesa', $desaA1->ms_desa_id)
            ->assertSee('GENERUS A1')
            ->assertDontSee('GENERUS A2')
            ->call('parameterUpdated', null)
            ->assertViewHas('statistik', function ($statistik) {
                return $statistik['total'] === 2
                    && $statistik['sudah'] === 1
                    && $statistik['belum'] === 1
                    && $statistik['nonaktif'] === 0;
            })
            ->assertSee('GENERUS A1')
            ->assertSee('GENERUS A2')
            ->assertDontSee('GENERUS B')
            ->assertSee('data-bs-target="#ModalInfoAkunGenerus"', false)
            ->assertSee('data-bs-target="#ModalKonfirmasiResetAkunGenerus"', false);

        $component->set('statusAkun', 'belum')
            ->assertSee('GENERUS A2')
            ->assertDontSee('GENERUS A1');

        $component->set('statusAkun', '')
            ->set('search', 'A2')
            ->assertSee('GENERUS A2')
            ->assertDontSee('GENERUS A1');

        $component->set('search', '')
            ->call('parameterUpdated', $desaA1->ms_desa_id)
            ->assertViewHas('statistik', function ($statistik) {
                return $statistik['total'] === 1
                    && $statistik['sudah'] === 1
                    && $statistik['belum'] === 0;
            })
            ->assertSee('GENERUS A1')
            ->assertDontSee('GENERUS A2');
    }

    public function test_generate_semua_hanya_membuat_akun_untuk_generus_yang_accessible(): void
    {
        $desaA = $this->makeDesa('Desa Generate A');
        $desaB = $this->makeDesa('Desa Generate B');

        $kelompokA = $this->makeKelompok($desaA, 'Kelompok Generate A');
        $kelompokB = $this->makeKelompok($desaB, 'Kelompok Generate B');

        $generusA1 = $this->makeGenerus($kelompokA, 'Generus Generate A1');
        $generusA2 = $this->makeGenerus($kelompokA, 'Generus Generate A2');
        $generusB = $this->makeGenerus($kelompokB, 'Generus Generate B');

        $admin = $this->makeAdmin('ADMIN', [['kelompok', $kelompokA->ms_kelompok_id]]);
        $this->actingAs($admin);

        $component = Livewire::test(Create::class)->call('generateAllMissing');

        $credentials = $component->get('credentials');

        $this->assertCount(2, $credentials);
        $this->assertSame(
            [$generusA1->ms_generus_id, $generusA2->ms_generus_id],
            collect($credentials)->pluck('ms_generus_id')->sort()->values()->all()
        );

        foreach ($credentials as $credential) {
            $this->assertMatchesRegularExpression('/^GNR\d{4,}$/', $credential['username']);

            $account = User::where('username', $credential['username'])->firstOrFail();
            $this->assertNotSame($credential['password'], $account->password);

            $this->assertSame('GENERUS', $account->peran);
            $this->assertSame(1, (int) $account->is_active);
            $this->assertNull($account->email);
            $this->assertTrue(Hash::check($credential['password'], $account->password));
        }

        $this->assertNotNull($generusA1->fresh()->pengguna);
        $this->assertNotNull($generusA2->fresh()->pengguna);
        $this->assertNull($generusB->fresh()->pengguna);

        $component->assertDispatchedBrowserEvent('alertify-success')
            ->assertNotDispatchedBrowserEvent('show-modal');
    }

    public function test_generate_filter_hanya_membuat_akun_sesuai_kelompok_terpilih(): void
    {
        $desa = $this->makeDesa('Desa Filter');
        $kelompok1 = $this->makeKelompok($desa, 'Kelompok Filter 1');
        $kelompok2 = $this->makeKelompok($desa, 'Kelompok Filter 2');

        $generus1 = $this->makeGenerus($kelompok1, 'Generus Filter 1');
        $generus2 = $this->makeGenerus($kelompok2, 'Generus Filter 2');

        $admin = $this->makeAdmin('ADMIN', [
            ['kelompok', $kelompok1->ms_kelompok_id],
            ['kelompok', $kelompok2->ms_kelompok_id],
        ]);
        $this->actingAs($admin);

        $component = Livewire::test(Create::class)
            ->set('selectedKelompok', $kelompok1->ms_kelompok_id)
            ->call('generateFiltered');

        $this->assertCount(1, $component->get('credentials'));
        $this->assertNotNull($generus1->fresh()->pengguna);
        $this->assertNull($generus2->fresh()->pengguna);
    }

    public function test_generate_tidak_bisa_untuk_generus_di_luar_akses(): void
    {
        $desaA = $this->makeDesa('Desa Batas A');
        $desaB = $this->makeDesa('Desa Batas B');
        $kelompokA = $this->makeKelompok($desaA, 'Kelompok Batas A');
        $kelompokB = $this->makeKelompok($desaB, 'Kelompok Batas B');

        $generusB = $this->makeGenerus($kelompokB, 'Generus Batas B');

        $this->actingAs(
            $this->makeAdmin('ADMIN', [['kelompok', $kelompokA->ms_kelompok_id]])
        );

        $component = Livewire::test(Create::class);

        $this->expectException(HttpException::class);

        $component->instance()->generateForGenerus($generusB->ms_generus_id);
    }

    public function test_service_generate_idempoten_dan_menghindari_username_terpakai(): void
    {
        $desa = $this->makeDesa('Desa Service');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Service');

        $generus1 = $this->makeGenerus($kelompok, 'Generus Service 1');
        $generus2 = $this->makeGenerus($kelompok, 'Generus Service 2');

        $sequence = (int) (DB::table('ms_sequence')
            ->where('name', UsernameGenerator::SEQUENCE_NAME)
            ->value('value') ?? 0);
        $usedUsername = UsernameGenerator::format($sequence + 1);
        $expectedUsername = UsernameGenerator::format($sequence + 2);

        $this->makeAccount($generus1, $usedUsername);

        $service = app(GenerusAccountService::class);

        $credentials = $service->generateForGenerusIds([
            $generus1->ms_generus_id,
            $generus2->ms_generus_id,
        ]);

        $this->assertCount(1, $credentials);
        $this->assertNotSame($usedUsername, $credentials[0]['username']);
        $this->assertSame($expectedUsername, $credentials[0]['username']);
        $this->assertSame($generus2->ms_generus_id, $credentials[0]['ms_generus_id']);

        $again = $service->generateForGenerusIds([
            $generus1->ms_generus_id,
            $generus2->ms_generus_id,
        ]);

        $this->assertSame([], $again);
        $this->assertSame(1, User::where('ms_generus_id', $generus1->ms_generus_id)->count());
        $this->assertSame(1, User::where('ms_generus_id', $generus2->ms_generus_id)->count());
    }

    public function test_reset_password_menjaga_username_relasi_dan_peran(): void
    {
        $desa = $this->makeDesa('Desa Reset');
        $kelompok = $this->makeKelompok($desa, 'Kelompok Reset');
        $generus = $this->makeGenerus($kelompok, 'Generus Reset');

        $account = $this->makeAccount($generus, 'GNR900200', 'password-lama');

        $admin = $this->makeAdmin('ADMIN', [['kelompok', $kelompok->ms_kelompok_id]]);
        $this->actingAs($admin);

        $component = Livewire::test(ResetPassword::class)
            ->call('prepareResetPassword', $generus->ms_generus_id)
            ->assertSet('resetTargetId', $generus->ms_generus_id)
            ->call('confirmResetPassword');

        $credentials = $component->get('credentials');

        $this->assertCount(1, $credentials);
        $this->assertSame('GNR900200', $credentials[0]['username']);
        $this->assertSame($generus->ms_generus_id, $credentials[0]['ms_generus_id']);

        $account->refresh();

        $this->assertSame('GNR900200', $account->username);
        $this->assertSame('GENERUS', $account->peran);
        $this->assertSame($generus->ms_generus_id, $account->ms_generus_id);
        $this->assertTrue((bool) $account->is_active);
        $this->assertFalse(Hash::check('password-lama', $account->password));
        $this->assertTrue(Hash::check($credentials[0]['password'], $account->password));

        $component->assertNotDispatchedBrowserEvent('hide-modal')
            ->assertNotDispatchedBrowserEvent('show-modal');
    }

    public function test_export_hanya_menggunakan_kredensial_operasi_saat_ini(): void
    {
        $admin = $this->makeAdmin('ADMIN');
        $this->actingAs($admin);

        \Carbon\Carbon::setTestNow('2026-12-16 10:00:00');
        Excel::fake();

        try {
            $component = Livewire::test(Create::class);
            $instance = $component->instance();

            $instance->credentials = [
                [
                    'ms_generus_id' => 1,
                    'nama_generus' => 'GENERUS EXPORT',
                    'username' => 'GNR900300',
                    'password' => 'PasswordSekali',
                ],
            ];
            $instance->credentialLabel = 'Generate Akun (1 akun)';

            $this->assertNotNull($instance->exportCredentials());

            Excel::assertDownloaded(
                'kredensial-generus-20261216-100000.xlsx',
                function ($export) {
                    return $export instanceof KredensialGenerusExport
                        && $export->array() === [
                            [1, 'GENERUS EXPORT', 'GNR900300', 'PasswordSekali'],
                        ];
                }
            );
        } finally {
            Excel::fake(false);
            \Carbon\Carbon::setTestNow();
        }
    }

    public function test_form_pengguna_existing_tidak_bisa_memberi_peran_generus(): void
    {
        $superAdmin = $this->makeAdmin('SUPERADMIN');
        $this->actingAs($superAdmin);

        $target = $this->makeAdmin('ADMIN');
        $email = 'calon.generus.'.Str::lower(Str::random(8)).'@example.test';

        Livewire::test(PenggunaCreate::class)
            ->set('nama', 'Calon Generus')
            ->set('email', $email)
            ->set('password', 'secret-password')
            ->set('peran', 'GENERUS')
            ->set('scope_type', 'daerah')
            ->call('save')
            ->assertHasErrors(['peran']);

        $this->assertDatabaseMissing('ms_pengguna', ['email' => $email]);

        Livewire::test(PenggunaEdit::class)
            ->call('initEdit', $target->ms_pengguna_id)
            ->set('peran', 'GENERUS')
            ->call('updatePengguna')
            ->assertHasErrors(['peran']);

        $this->assertSame('ADMIN', $target->fresh()->peran);
    }
}
