<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Department;
use App\Models\User;

class DepartmentPolicy extends AccessPolicy
{
    public function viewAny(User $user, ?int $departmentId = null): bool
    {
        return $this->allows($user, ...self::MANAGEMENT) || $this->coordinatorInDepartment($user, $departmentId);
    }

    public function view(User $user, Department $department): bool
    {
        return $this->viewAny($user, $department->id);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR);
    }

    public function update(User $user, Department $department): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR);
    }

    public function delete(User $user, Department $department): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR);
    }
}
