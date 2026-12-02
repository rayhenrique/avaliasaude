<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\DepartmentRequest;
use App\Http\Requests\DirectorySearchRequest;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DepartmentController extends Controller
{
    public function index(DirectorySearchRequest $request): JsonResponse
    {
        $user = $request->user();
        $department = $user->role === UserRole::Coordenador ? $user->department_id : null;
        Gate::authorize('viewAny', [Department::class, $department]);

        return response()->json(Department::query()
            ->when($department !== null, fn ($query) => $query->whereKey($department))
            ->when(filled($term = $request->validated('search')), fn ($query) => $query->whereLike('name', '%'.$term.'%'))
            ->orderBy('name')->orderBy('id')->paginate()->withQueryString());
    }

    public function show(Department $department): JsonResponse
    {
        Gate::authorize('view', $department);

        return response()->json($department);
    }

    public function store(DepartmentRequest $request): JsonResponse
    {
        return response()->json(Department::query()->create($request->validated())->refresh(), 201);
    }

    public function update(DepartmentRequest $request, Department $department): JsonResponse
    {
        $department->update($request->validated());

        return response()->json($department->refresh());
    }

    public function destroy(Department $department): Response
    {
        Gate::authorize('delete', $department);
        $department->delete();

        return response()->noContent();
    }
}
