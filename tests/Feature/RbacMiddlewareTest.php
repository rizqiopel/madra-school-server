<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RbacMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'role:admin,staf_tu'])
            ->get('/_test/admin-only', fn () => response('allowed'));
    }

    public function test_allowed_roles_can_access_protected_route(): void
    {
        $admin = User::factory()->admin()->create();
        $stafTu = User::factory()->stafTu()->create();

        $this->actingAs($admin)->get('/_test/admin-only')->assertOk()->assertSee('allowed');
        $this->actingAs($stafTu)->get('/_test/admin-only')->assertOk()->assertSee('allowed');
    }

    public function test_disallowed_roles_receive_forbidden(): void
    {
        $siswa = User::factory()->siswa()->create();
        $guru = User::factory()->guru()->create();

        $this->actingAs($siswa)->get('/_test/admin-only')->assertForbidden();
        $this->actingAs($guru)->get('/_test/admin-only')->assertForbidden();
    }

    public function test_role_permission_seeder_populates_all_five_school_roles(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $guru = User::factory()->guru()->create();
        $siswa = User::factory()->siswa()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->hasPermission('system.manage'));
        $this->assertTrue($guru->hasPermission('academic.manage'));
        $this->assertFalse($guru->hasPermission('system.manage'));
        $this->assertTrue($siswa->hasPermission('academic.self'));
        $this->assertFalse($siswa->hasPermission('finance.manage'));
        $this->assertSame(UserRole::Guru, $guru->role);
    }
}
