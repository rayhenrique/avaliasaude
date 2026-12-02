<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\DirectorySearchRequest;
use App\Http\Requests\EmployeeRequest;
use App\Models\Employee;
use App\Services\EmployeeManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class EmployeeController extends Controller
{
    public function index(DirectorySearchRequest $request): JsonResponse
    {
        $actor = $request->user();
        Gate::authorize('viewAny', Employee::class);

        return response()->json(Employee::query()->with(['department:id,name', 'jobTitle:id,name'])
            ->when($actor->role === UserRole::Coordenador, fn ($query) => $query
                ->whereIn('department_id', $actor->coordinatorDepartmentIds()))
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

    public function store(EmployeeRequest $request, EmployeeManagementService $service): JsonResponse
    {
        return $this->detail($service->create($request->user(), $request->validated()), 201);
    }

    public function update(EmployeeRequest $request, Employee $employee, EmployeeManagementService $service): JsonResponse
    {
        return $this->detail($service->update($request->user(), $employee, $request->validated()));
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
