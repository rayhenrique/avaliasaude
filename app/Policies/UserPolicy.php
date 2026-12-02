<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\User;

class UserPolicy extends AccessPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allows($user, UserRole::Superadmin);
    }

    public function view(User $user, User $target): bool
    {
        return $this->allows($user, UserRole::Superadmin);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, UserRole::Superadmin);
    }

    public function update(User $user, User $target): bool
    {
        return $this->allows($user, UserRole::Superadmin);
    }

    public function activate(User $user, User $target): bool
    {
        return $this->allows($user, UserRole::Superadmin);
    }

    public function deactivate(User $user, User $target): bool
    {
        return $this->allows($user, UserRole::Superadmin) && (! $user->exists || ! $user->is($target));
    }

    public function approve(User $user, User $target): bool
    {
        return $this->allows($user, UserRole::Superadmin)
            && (! $user->exists || ! $user->is($target))
            && $target->role === UserRole::Coordenador
            && $target->approval_status === ApprovalStatus::Pending;
    }

    public function reject(User $user, User $target): bool
    {
        return $this->approve($user, $target);
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $this->allows($user, UserRole::Superadmin);
    }
}
