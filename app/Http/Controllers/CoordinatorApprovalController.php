<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Http\Requests\UserRejectRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CoordinatorApprovalController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        return response()->json(User::query()->with('department:id,name')
            ->where('role', UserRole::Coordenador)
            ->where('approval_status', ApprovalStatus::Pending)
            ->orderBy('id')->paginate(15, ['id', 'name', 'email', 'department_id', 'approval_status', 'created_at']));
    }

    public function approve(Request $request, User $coordinator, UserManagementService $service): JsonResponse
    {
        Gate::authorize('approve', $coordinator);

        return $this->decision($service->approve($request->user(), $coordinator));
    }

    public function reject(UserRejectRequest $request, User $coordinator, UserManagementService $service): JsonResponse
    {
        return $this->decision($service->reject($request->user(), $coordinator, $request->validated('rejection_reason')));
    }

    private function decision(User $candidate): JsonResponse
    {
        return response()->json($candidate->only(['id', 'approval_status', 'approved_by', 'approved_at', 'rejection_reason']));
    }
}
