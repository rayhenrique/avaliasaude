<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Http\Requests\EmployeeRequest;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EmployeeManagementService
{
    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data): Employee
    {
        try {
            return DB::transaction(function () use ($actor, $data): Employee {
                $actor = User::query()->sharedLock()->findOrFail($actor->getKey());
                Gate::forUser($actor)->authorize('create', [Employee::class, (int) $data['department_id']]);
                abort_if($actor->role === UserRole::Coordenador && ! ($data['is_active'] ?? true), 403);

                $employee = new Employee($data);
                $employee->created_by = $actor->getKey();
                $employee->save();

                return $employee->refresh();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['cpf' => EmployeeRequest::DUPLICATE_CPF]);
        }
    }

    /** @param array<string, mixed> $data */
    public function update(User $actor, Employee $employee, array $data): Employee
    {
        try {
            return DB::transaction(function () use ($actor, $employee, $data): Employee {
                $actor = User::query()->sharedLock()->findOrFail($actor->getKey());
                $current = Employee::query()->lockForUpdate()->findOrFail($employee->getKey());
                Gate::forUser($actor)->authorize('update', [$current, (int) ($data['department_id'] ?? $current->department_id)]);
                $current->update($data);

                return $current;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['cpf' => EmployeeRequest::DUPLICATE_CPF]);
        }
    }
}
