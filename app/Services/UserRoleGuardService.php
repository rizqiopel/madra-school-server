<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Menjaga agar sistem selalu memiliki minimal satu super admin aktif.
 */
class UserRoleGuardService
{
    public function isActiveSuperAdmin(User $user): bool
    {
        return $user->is_active && $user->hasRole(UserRole::SuperAdmin);
    }

    /**
     * @param  list<string>  $newRoles
     */
    public function wouldRemoveLastSuperAdmin(User $user, array $newRoles, bool $willBeActive): bool
    {
        if (! $this->isActiveSuperAdmin($user)) {
            return false;
        }

        $keepsRole = in_array(UserRole::SuperAdmin->value, $newRoles, true);

        if ($keepsRole && $willBeActive) {
            return false;
        }

        return $this->countOtherActiveSuperAdmins($user) === 0;
    }

    public function countOtherActiveSuperAdmins(User $user): int
    {
        return User::query()
            ->whereKeyNot($user->id)
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->where('role', UserRole::SuperAdmin->value)
                    ->orWhereHas('roles', fn ($roles) => $roles->where('name', UserRole::SuperAdmin->value));
            })
            ->count();
    }
}
