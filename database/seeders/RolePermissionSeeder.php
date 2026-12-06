<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed core school roles and permissions.
     */
    public function run(): void
    {
        $rolePermissions = [
            UserRole::Admin->value => [
                'system.manage',
                'school.manage',
                'master.manage',
                'users.manage',
                'attendance.manage',
                'academic.manage',
                'finance.manage',
            ],
            UserRole::KepalaSekolah->value => [
                'school.view',
                'master.view',
                'attendance.view',
                'academic.view',
                'finance.view',
            ],
            UserRole::Guru->value => [
                'master.view',
                'attendance.manage',
                'academic.manage',
            ],
            UserRole::StafTu->value => [
                'master.manage',
                'users.manage',
                'attendance.view',
                'finance.manage',
            ],
            UserRole::Siswa->value => [
                'attendance.self',
                'academic.self',
            ],
        ];

        $allPermissionNames = collect($rolePermissions)->flatten()->unique()->values();

        $permissionMap = [];
        foreach ($allPermissionNames as $permissionName) {
            $permission = Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
            $permissionMap[$permissionName] = $permission->id;
        }

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $permissionIds = array_map(
                fn (string $name): int => $permissionMap[$name],
                $permissions,
            );

            $role->permissions()->sync($permissionIds);
        }
    }
}
