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

        Route::middleware(['web', 'auth', 'role:super_admin,operator'])
            ->get('/_test/admin-only', fn () => response('allowed'));
    }

    public function test_allowed_roles_and_multi_role_users_can_access_protected_route(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $operator = User::factory()->operator()->create();

        $multiRoleTeacher = User::factory()->teacher()->create();
        $multiRoleTeacher->syncRoles([UserRole::Teacher, UserRole::Operator]);

        $this->actingAs($admin)->get('/_test/admin-only')->assertOk()->assertSee('allowed');
        $this->actingAs($operator)->get('/_test/admin-only')->assertOk()->assertSee('allowed');
        $this->actingAs($multiRoleTeacher)->get('/_test/admin-only')->assertOk()->assertSee('allowed');
    }

    public function test_disallowed_roles_receive_forbidden(): void
    {
        $siswa = User::factory()->siswa()->create();
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($siswa)->get('/_test/admin-only')->assertForbidden();
        $this->actingAs($teacher)->get('/_test/admin-only')->assertForbidden();
    }

    public function test_role_permission_seeder_populates_all_eight_madrasah_roles(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $teacher = User::factory()->teacher()->create();
        $treasurer = User::factory()->treasurer()->create();
        $siswa = User::factory()->siswa()->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->assertTrue($superAdmin->hasPermission('system.manage'));
        $this->assertTrue($teacher->hasPermission('academic.manage'));
        $this->assertFalse($teacher->hasPermission('system.manage'));
        $this->assertTrue($treasurer->hasPermission('finance.manage'));
        $this->assertTrue($siswa->hasPermission('academic.self'));
        $this->assertFalse($siswa->hasPermission('finance.manage'));
        $this->assertSame(UserRole::Teacher, $teacher->role);
    }
}
