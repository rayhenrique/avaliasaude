<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

abstract class AccessPolicy
{
    protected const array ADMIN_AND_HR = [UserRole::Superadmin, UserRole::Rh];

    protected const array MANAGEMENT = [...self::ADMIN_AND_HR, UserRole::Secretario, UserRole::Subsecretario];

    protected const array ALL_ROLES = [...self::MANAGEMENT, UserRole::Coordenador];

    protected function allows(User $user, UserRole ...$roles): bool
    {
        return $user->hasApprovedAccess() && in_array($user->role, $roles, true);
    }

    protected function coordinatorInDepartment(User $user, ?int $departmentId): bool
    {
        return $this->allows($user, UserRole::Coordenador)
            && $user->coordinatorDepartmentIds()
                ->when($departmentId !== null, fn ($query) => $query->whereKey($departmentId))
                ->exists();
    }
}
