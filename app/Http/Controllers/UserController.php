<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UserFilterRequest;
use App\Http\Requests\UserPasswordRequest;
use App\Http\Requests\UserRejectRequest;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(UserFilterRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';

        $users = User::query()
            ->with('department:id,name')
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters): void {
                $term = (string) $filters['search'];
                $query->where(fn (Builder $query) => $query
                    ->whereLike('name', '%'.$term.'%')
                    ->orWhereLike('email', '%'.$term.'%'));
            })
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->where('role', $role))
            ->when($filters['department_id'] ?? null, fn (Builder $query, int|string $department) => $query->where('department_id', $department))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'))
            ->when($filters['approval'] ?? null, fn (Builder $query, string $approval) => $query->where('approval_status', $approval))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user): array => $this->payload($user));

        return response()->json($users);
    }

    public function show(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        return $this->respond($user);
    }

    public function store(UserRequest $request, UserManagementService $service): JsonResponse
    {
        return $this->respond($service->create($request->user(), $request->validated()), 201);
    }

    public function update(UserRequest $request, User $user, UserManagementService $service): JsonResponse
    {
        return $this->respond($service->update($request->user(), $user, $request->validated()));
    }

    public function activate(Request $request, User $user, UserManagementService $service): JsonResponse
    {
        Gate::authorize('activate', $user);

        return $this->respond($service->activate($request->user(), $user));
    }

    public function deactivate(Request $request, User $user, UserManagementService $service): JsonResponse
    {
        Gate::authorize('deactivate', $user);

        return $this->respond($service->deactivate($request->user(), $user));
    }

    public function approve(Request $request, User $user, UserManagementService $service): JsonResponse
    {
        Gate::authorize('approve', $user);

        return $this->respond($service->approve($request->user(), $user));
    }

    public function reject(UserRejectRequest $request, User $user, UserManagementService $service): JsonResponse
    {
        return $this->respond($service->reject($request->user(), $user, $request->validated('rejection_reason')));
    }

    public function resetPassword(UserPasswordRequest $request, User $user, UserManagementService $service): JsonResponse
    {
        return $this->respond($service->resetPassword($request->user(), $user, $request->validated('password')));
    }

    private function respond(User $user, int $status = 200): JsonResponse
    {
        $user->load('department:id,name');

        return response()->json($this->payload($user), $status);
    }

    /** @return array<string, mixed> */
    private function payload(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'department_id' => $user->department_id,
            'department' => $user->department === null ? null : [
                'id' => $user->department->getKey(),
                'name' => $user->department->name,
            ],
            'approval_status' => $user->approval_status->value,
            'approved_at' => $user->approved_at?->toIso8601String(),
            'rejection_reason' => $user->rejection_reason,
            'is_active' => $user->is_active,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
