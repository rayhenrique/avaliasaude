<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\User;

class UserApprovalPolicy extends AccessPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR);
    }

    public function approve(User $user, User $candidate): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR)
            && (! $user->exists || ! $user->is($candidate))
            && $candidate->role === UserRole::Coordenador
            && $candidate->approval_status === ApprovalStatus::Pending;
    }

    public function reject(User $user, User $candidate): bool
    {
        return $this->approve($user, $candidate);
    }
}
