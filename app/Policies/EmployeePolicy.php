<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy extends AccessPolicy
{
    public function viewAny(User $user, ?int $departmentId = null): bool
    {
        return $this->allows($user, ...self::MANAGEMENT) || $this->coordinatorInDepartment($user, $departmentId);
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->viewAny($user, $employee->department_id);
    }

    public function create(User $user, ?int $departmentId = null): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR) || $this->coordinatorInDepartment($user, $departmentId);
    }

    /** Pass the effective destination department for coordinator updates. */
    public function update(User $user, Employee $employee, ?int $departmentId = null): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR)
            || ($employee->is_active && $this->coordinatorInDepartment($user, $employee->department_id)
                && $this->coordinatorInDepartment($user, $departmentId));
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR);
    }

    public function deactivate(User $user, Employee $employee): bool
    {
        return $this->update($user, $employee, $employee->department_id);
    }
}
