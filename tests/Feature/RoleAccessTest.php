<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'role:admin'])
            ->get('/_test/admin-only', fn () => response('ok'));

        Route::middleware(['web', 'auth', 'role:admin,kepsek'])
            ->get('/_test/management', fn () => response('ok'));
    }

    public function test_guest_is_redirected_to_login_on_protected_route(): void
    {
        $this->get('/_test/admin-only')
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_access_admin_only_route(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/_test/admin-only')
            ->assertOk();
    }

    public function test_non_admin_roles_cannot_access_admin_only_route(): void
    {
        $roles = [UserRole::Siswa, UserRole::Guru, UserRole::Kepsek];

        foreach ($roles as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)
                ->get('/_test/admin-only')
                ->assertForbidden();
        }
    }

    public function test_multi_role_middleware_allows_listed_roles_only(): void
    {
        $admin = User::factory()->admin()->create();
        $kepsek = User::factory()->kepsek()->create();
        $guru = User::factory()->guru()->create();
        $siswa = User::factory()->create();

        $this->actingAs($admin)->get('/_test/management')->assertOk();
        $this->actingAs($kepsek)->get('/_test/management')->assertOk();
        $this->actingAs($guru)->get('/_test/management')->assertForbidden();
        $this->actingAs($siswa)->get('/_test/management')->assertForbidden();
    }

    public function test_inactive_user_is_forbidden_even_with_matching_role(): void
    {
        $inactiveAdmin = User::factory()->admin()->create(['is_active' => false]);

        $this->actingAs($inactiveAdmin)
            ->get('/_test/admin-only')
            ->assertForbidden();
    }

    public function test_public_registration_routes_are_disabled(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@smknm.sch.id',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();
    }

    public function test_users_can_still_login_with_email_and_password(): void
    {
        $guru = User::factory()->guru()->create();

        $response = $this->post('/login', [
            'email' => $guru->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($guru);
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
