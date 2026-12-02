<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\CycleStatus;
use App\Enums\UserRole;
use App\Models\EvaluationCycle;
use App\Models\User;

class EvaluationCyclePolicy extends AccessPolicy
{
    public function viewAny(User $user, ?CycleStatus $status = null): bool
    {
        return $this->allows($user, ...self::MANAGEMENT)
            || ($status === CycleStatus::Open && $this->allows($user, UserRole::Coordenador));
    }

    public function view(User $user, EvaluationCycle $cycle): bool
    {
        return $this->viewAny($user, $cycle->status);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ...self::MANAGEMENT);
    }

    public function update(User $user, EvaluationCycle $cycle): bool
    {
        return $this->allows($user, ...self::MANAGEMENT);
    }

    public function open(User $user, EvaluationCycle $cycle): bool
    {
        return $this->allows($user, ...self::MANAGEMENT);
    }

    public function close(User $user, EvaluationCycle $cycle): bool
    {
        return $this->allows($user, ...self::MANAGEMENT);
    }
}
