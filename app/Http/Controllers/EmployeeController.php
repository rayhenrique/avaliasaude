<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\DirectorySearchRequest;
use App\Http\Requests\EmployeeRequest;
use App\Models\Employee;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function index(DirectorySearchRequest $request): JsonResponse
    {
        $actor = $request->user();
        $department = $actor->role === UserRole::Coordenador ? $actor->department_id : null;
        Gate::authorize('viewAny', [Employee::class, $department]);

        return response()->json(Employee::query()->with(['department:id,name', 'jobTitle:id,name'])
            ->when($department !== null, fn ($query) => $query->where('department_id', $department))
            ->when(filled($term = $request->validated('search')), function ($query) use ($term): void {
                $cpf = preg_match('/\A[0-9.\- ]+\z/', $term) === 1 ? preg_replace('/[^0-9]/', '', $term) : '';
                $query->where(fn ($query) => $query->whereLike('name', '%'.$term.'%')
                    ->when($cpf !== '', fn ($query) => $query->orWhereLike('cpf', '%'.$cpf.'%')));
            })
            ->orderBy('name')->orderBy('id')->paginate()->withQueryString()
            ->through(fn (Employee $employee) => $employee->append('formatted_cpf')));
    }

    public function show(Employee $employee): JsonResponse
    {
        Gate::authorize('view', $employee);

        return $this->detail($employee);
    }

    public function edit(Employee $employee): JsonResponse
    {
        Gate::authorize('update', [$employee, $employee->department_id]);

        return $this->detail($employee);
    }

    public function store(EmployeeRequest $request): JsonResponse
    {
        $data = $request->validated();
        Gate::authorize('create', [Employee::class, (int) $data['department_id']]);
        abort_if($request->user()->role === UserRole::Coordenador && ! ($data['is_active'] ?? true), 403);

        try {
            $employee = new Employee($data);
            $employee->created_by = $request->user()->getKey();
            $employee->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['cpf' => EmployeeRequest::DUPLICATE_CPF]);
        }

        return $this->detail($employee->refresh(), 201);
    }

    public function update(EmployeeRequest $request, Employee $employee): JsonResponse
    {
        $data = $request->validated();
        try {
            $employee = DB::transaction(function () use ($employee, $data): Employee {
                $current = Employee::query()->lockForUpdate()->findOrFail($employee->getKey());
                Gate::authorize('update', [$current, (int) ($data['department_id'] ?? $current->department_id)]);
                $current->update($data);

                return $current;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['cpf' => EmployeeRequest::DUPLICATE_CPF]);
        }

        return $this->detail($employee);
    }

    public function destroy(Employee $employee): Response
    {
        Gate::authorize('delete', $employee);
        $employee->delete();

        return response()->noContent();
    }

    private function detail(Employee $employee, int $status = 200): JsonResponse
    {
        return response()->json($employee->load(['department:id,name', 'jobTitle:id,name'])->append('formatted_cpf'), $status);
    }
}
