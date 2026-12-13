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

    public function test_last_active_super_admin_cannot_be_demoted_or_deactivated(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)
            ->put(route('system.users.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'roles' => [UserRole::Teacher->value],
                'is_active' => true,
            ])
            ->assertRedirect(route('system.users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($admin->refresh()->hasRole(UserRole::SuperAdmin));

        $this->actingAs($admin)
            ->put(route('system.users.update', $admin), [
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'roles' => [UserRole::SuperAdmin->value],
                'is_active' => false,
            ])
            ->assertRedirect(route('system.users.index'))
            ->assertSessionHas('error');

        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_super_admin_can_be_demoted_when_another_active_super_admin_exists(): void
    {
        $first = User::factory()->superAdmin()->create();
        $second = User::factory()->superAdmin()->create();

        $this->actingAs($second)
            ->put(route('system.users.update', $first), [
                'name' => $first->name,
                'username' => $first->username,
                'email' => $first->email,
                'roles' => [UserRole::Teacher->value],
                'is_active' => true,
            ])
            ->assertRedirect(route('system.users.index'))
            ->assertSessionHas('status');

        $this->assertFalse($first->refresh()->hasRole(UserRole::SuperAdmin));
    }
}
