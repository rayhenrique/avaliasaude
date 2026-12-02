<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\EvaluationTemplate;
use App\Models\User;

class EvaluationTemplatePolicy extends AccessPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allows($user, ...self::MANAGEMENT);
    }

    public function view(User $user, EvaluationTemplate $template): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ...self::MANAGEMENT);
    }

    public function update(User $user, EvaluationTemplate $template): bool
    {
        return $this->allows($user, ...self::MANAGEMENT);
    }

    public function duplicate(User $user, EvaluationTemplate $template): bool
    {
        return $this->allows($user, ...self::MANAGEMENT);
    }
}
