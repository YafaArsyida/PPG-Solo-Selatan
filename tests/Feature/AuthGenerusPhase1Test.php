<?php

namespace Tests\Feature;

use App\Models\Generus;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthGenerusPhase1Test extends TestCase
{
    use DatabaseTransactions;

    private function makeAdmin(string $peran = 'ADMIN', array $overrides = []): User
    {
        return User::create(array_merge([
            'nama' => 'Admin Test',
            'email' => 'admin.' . Str::lower(Str::random(8)) . '@example.test',
            'password' => 'secret-password',
            'peran' => $peran,
            'is_active' => true,
        ], $overrides));
    }

    private function makeGenerusWithAccount(array $userOverrides = [], array $generusOverrides = []): array
    {
        $kelompokId = DB::table('ms_kelompok')->value('ms_kelompok_id') ?? 1;

        $generus = Generus::create(array_merge([
            'ms_kelompok_id' => $kelompokId,
            'nama_generus' => 'Generus Test',
            'status_generus' => 'sambung',
        ], $generusOverrides));

        $username = $userOverrides['username']
            ?? 'GNR' . str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $user = User::create(array_merge([
            'nama' => $username,
            'username' => $username,
            'email' => null,
            'password' => 'secret-password',
            'peran' => 'GENERUS',
            'ms_generus_id' => $generus->ms_generus_id,
            'is_active' => true,
        ], $userOverrides));

        return [$user, $generus];
    }

    public function test_admin_can_login_with_email_and_is_redirected_to_admin_dashboard(): void
    {
        $admin = $this->makeAdmin('ADMIN');

        $response = $this->post(route('login.authenticate'), [
            'email' => $admin->email,
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_generus_can_login_with_username_and_is_redirected_to_portal(): void
    {
        [$user] = $this->makeGenerusWithAccount(['username' => 'GNR900001']);

        $response = $this->post(route('login.authenticate'), [
            'email' => 'GNR900001',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('generus.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_generus_username_input_is_normalized_to_uppercase(): void
    {
        [$user] = $this->makeGenerusWithAccount(['username' => 'GNR900002']);

        $response = $this->post(route('login.authenticate'), [
            'email' => 'gnr900002',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('generus.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_accepts_login_field_fallback(): void
    {
        [$user] = $this->makeGenerusWithAccount(['username' => 'GNR900003']);

        $response = $this->post(route('login.authenticate'), [
            'login' => 'GNR900003',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('generus.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $admin = $this->makeAdmin('ADMIN');

        $response = $this->post(route('login.authenticate'), [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHas('loginError');
        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login(): void
    {
        $admin = $this->makeAdmin('ADMIN', ['is_active' => false]);

        $response = $this->post(route('login.authenticate'), [
            'email' => $admin->email,
            'password' => 'secret-password',
        ]);

        $response->assertSessionHas('loginError', 'Akun Anda tidak aktif.');
        $this->assertGuest();
    }

    public function test_generus_cannot_access_admin_dashboard_or_profile(): void
    {
        [$user] = $this->makeGenerusWithAccount(['username' => 'GNR900004']);

        $this->actingAs($user)->get(route('dashboard.index'))->assertForbidden();
        $this->actingAs($user)->get(route('sistem.profil-pengguna'))->assertForbidden();
    }

    public function test_admin_cannot_access_generus_portal(): void
    {
        $admin = $this->makeAdmin('ADMIN');

        $this->actingAs($admin)->get(route('generus.dashboard'))->assertForbidden();
    }

    public function test_root_redirects_by_role_and_guest_redirects_to_login(): void
    {
        [$generusUser] = $this->makeGenerusWithAccount(['username' => 'GNR900005']);
        $admin = $this->makeAdmin('ADMIN');

        $this->get(route('home'))->assertRedirect(route('login.index'));
        $this->actingAs($generusUser)->get(route('home'))->assertRedirect(route('generus.dashboard'));
        $this->actingAs($admin)->get(route('home'))->assertRedirect(route('dashboard.index'));
    }

    public function test_redirect_if_authenticated_no_longer_uses_home_path(): void
    {
        $admin = $this->makeAdmin('ADMIN');

        $response = $this->actingAs($admin)->get(route('login.index'));

        $response->assertRedirect(route('home'));
        $this->assertStringNotContainsString('/home', (string) $response->headers->get('Location'));
    }

    public function test_current_session_is_set_on_login_and_cleared_on_logout(): void
    {
        $admin = $this->makeAdmin('ADMIN');

        $this->post(route('login.authenticate'), [
            'email' => $admin->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard.index'));

        $admin->refresh();
        $this->assertNotNull($admin->current_session);

        $this->actingAs($admin)->post(route('logout'));

        $this->assertGuest();
        $admin->refresh();
        $this->assertNull($admin->current_session);
    }

    public function test_user_and_generus_relations_work(): void
    {
        [$user, $generus] = $this->makeGenerusWithAccount(['username' => 'GNR900006']);

        $this->assertTrue($user->isGenerus());
        $this->assertTrue($user->hasGenerusAccount());
        $this->assertTrue($user->generus->is($generus));
        $this->assertTrue($generus->pengguna->is($user));
    }

    public function test_username_must_be_unique(): void
    {
        $this->makeGenerusWithAccount(['username' => 'GNR900010']);

        $this->expectException(QueryException::class);

        $this->makeGenerusWithAccount(['username' => 'GNR900010']);
    }

    public function test_one_generus_cannot_have_two_accounts(): void
    {
        [, $generus] = $this->makeGenerusWithAccount(['username' => 'GNR900011']);

        $this->expectException(QueryException::class);

        User::create([
            'nama' => 'Duplikat',
            'username' => 'GNR900012',
            'email' => null,
            'password' => 'secret-password',
            'peran' => 'GENERUS',
            'ms_generus_id' => $generus->ms_generus_id,
            'is_active' => true,
        ]);
    }
}
