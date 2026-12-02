<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\JobTitle;
use App\Models\User;

class JobTitlePolicy extends AccessPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allows($user, ...self::ALL_ROLES);
    }

    public function view(User $user, JobTitle $jobTitle): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR);
    }

    public function update(User $user, JobTitle $jobTitle): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR);
    }

    public function delete(User $user, JobTitle $jobTitle): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR);
    }
}
