<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Http\Requests\RejectCoordinatorRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function approve(Request $request, User $coordinator): JsonResponse
    {
        return $this->decide($request->user(), $coordinator, ApprovalStatus::Approved, null);
    }

    public function reject(RejectCoordinatorRequest $request, User $coordinator): JsonResponse
    {
        return $this->decide($request->user(), $coordinator, ApprovalStatus::Rejected, $request->validated('rejection_reason'));
    }

    private function decide(User $actor, User $coordinator, ApprovalStatus $status, ?string $reason): JsonResponse
    {
        $candidate = DB::transaction(function () use ($actor, $coordinator, $status, $reason): User {
            $candidate = User::query()->lockForUpdate()->findOrFail($coordinator->getKey());
            Gate::forUser($actor)->authorize($status === ApprovalStatus::Approved ? 'approve' : 'reject', $candidate);

            $candidate->approved_by = $actor->getKey();
            $candidate->approved_at = now();
            $candidate->approval_status = $status;
            $candidate->rejection_reason = $reason;
            $candidate->save();

            return $candidate;
        }, 3);

        return response()->json($candidate->only(['id', 'approval_status', 'approved_by', 'approved_at', 'rejection_reason']));
    }
}
