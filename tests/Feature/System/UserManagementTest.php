<?php

namespace Tests\Feature\System;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_multi_role_user_update_and_reset_password(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)
            ->post(route('system.users.store'), [
                'name' => 'Ustadz Ahmad',
                'username' => 'ahmad.guru',
                'email' => 'ahmad@madrasah.sch.id',
                'password' => 'rahasia123',
                'roles' => [UserRole::Teacher->value, UserRole::Treasurer->value],
                'is_active' => true,
            ])
            ->assertRedirect(route('system.users.index'));

        $created = User::query()->where('username', 'ahmad.guru')->firstOrFail();
        $this->assertTrue($created->hasRole(UserRole::Teacher));
        $this->assertTrue($created->hasRole(UserRole::Treasurer));
        $this->assertFalse($created->hasRole(UserRole::SuperAdmin));

        $this->actingAs($admin)
            ->post(route('system.users.reset-password', $created), [
                'password' => 'barusekali99',
            ])
            ->assertRedirect(route('system.users.index'));

        $this->assertTrue(Hash::check('barusekali99', $created->refresh()->password));
    }

    public function test_non_privileged_users_cannot_manage_users(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->get(route('system.users.index'))->assertForbidden();
    }
}
