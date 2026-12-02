<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\CycleStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\User;

class EvaluationPolicy extends AccessPolicy
{
    public function viewAny(User $user, ?int $departmentId = null): bool
    {
        return $this->allows($user, ...self::MANAGEMENT) || $this->coordinatorInDepartment($user, $departmentId);
    }

    public function view(User $user, Evaluation $evaluation): bool
    {
        return $this->viewAny($user, $evaluation->department_id)
            && ($user->role !== UserRole::Coordenador
                || $evaluation->employee()->whereIn('employees.department_id', $user->coordinatorDepartmentIds())->exists());
    }

    public function evaluateCycle(User $user, EvaluationCycle $cycle): bool
    {
        return $cycle->status === CycleStatus::Open
            && ($this->allows($user, ...self::ADMIN_AND_HR) || $this->coordinatorInDepartment($user, null));
    }

    public function create(User $user, ?Employee $employee = null, ?EvaluationCycle $cycle = null): bool
    {
        return $employee !== null && $employee->is_active && ! $employee->trashed()
            && $cycle?->status === CycleStatus::Open
            && ($this->allows($user, ...self::ADMIN_AND_HR) || $this->coordinatorInDepartment($user, $employee->department_id));
    }
}
