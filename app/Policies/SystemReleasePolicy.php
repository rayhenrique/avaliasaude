<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SystemRelease;
use App\Models\User;

class SystemReleasePolicy extends AccessPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allows($user, ...self::ALL_ROLES);
    }

    public function view(User $user, SystemRelease $release): bool
    {
        return $this->allows($user, UserRole::Superadmin) || ($release->is_published && $this->viewAny($user));
    }

    public function create(User $user): bool
    {
        return $this->allows($user, UserRole::Superadmin);
    }

    public function update(User $user, SystemRelease $release): bool
    {
        return $this->allows($user, UserRole::Superadmin);
    }

    public function publish(User $user, SystemRelease $release): bool
    {
        return $this->allows($user, UserRole::Superadmin);
    }
}
