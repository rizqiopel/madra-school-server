<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed core MADRA madrasah roles and permissions.
     */
    public function run(): void
    {
        $rolePermissions = [
            UserRole::SuperAdmin->value => [
                'system.manage',
                'users.manage',
                'audit.view',
                'school.manage',
                'master.manage',
                'students.view_nik',
                'archive.manage',
                'letters.manage',
                'attendance.manage',
                'academic.manage',
                'finance.manage',
                'inventory.manage',
            ],
            UserRole::Headmaster->value => [
                'audit.view',
                'school.view',
                'master.view',
                'archive.view',
                'letters.approve',
                'attendance.view',
                'academic.view',
                'finance.view',
                'inventory.view',
            ],
            UserRole::Operator->value => [
                'system.manage',
                'users.manage',
                'school.manage',
                'master.manage',
                'students.view_nik',
                'archive.manage',
                'letters.manage',
                'attendance.manage',
                'academic.manage',
                'inventory.manage',
            ],
            UserRole::HeadOfAdministration->value => [
                'school.view',
                'master.manage',
                'students.view_nik',
                'archive.manage',
                'letters.manage',
                'inventory.manage',
            ],
            UserRole::Teacher->value => [
                'master.view',
                'archive.view',
                'attendance.manage',
                'academic.manage',
            ],
            UserRole::Treasurer->value => [
                'master.view',
                'archive.view',
                'finance.manage',
                'inventory.view',
            ],
            UserRole::Staff->value => [
                'master.view',
                'archive.manage',
                'letters.manage',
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
