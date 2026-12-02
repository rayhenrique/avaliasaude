<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\HelpArticleTargetRole;
use App\Enums\UserRole;
use App\Models\HelpArticle;
use App\Models\User;

class HelpArticlePolicy extends AccessPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->allows($user, ...self::ALL_ROLES);
    }

    public function view(User $user, HelpArticle $article): bool
    {
        return $this->allows($user, UserRole::Superadmin)
            || ($article->is_published && in_array($article->target_role, $this->readableTargets($user), true));
    }

    public function create(User $user): bool
    {
        return $this->allows($user, ...self::ADMIN_AND_HR);
    }

    public function update(User $user, HelpArticle $article): bool
    {
        return $this->create($user)
            && ($article->target_role !== HelpArticleTargetRole::Gestao || $user->role === UserRole::Superadmin);
    }

    /** @return list<HelpArticleTargetRole> */
    public function readableTargets(User $user): array
    {
        if (! $this->viewAny($user)) {
            return [];
        }

        return match ($user->role) {
            UserRole::Superadmin => HelpArticleTargetRole::cases(),
            UserRole::Coordenador => [HelpArticleTargetRole::All, HelpArticleTargetRole::Coordenador],
            UserRole::Rh => [HelpArticleTargetRole::All, HelpArticleTargetRole::Rh],
            default => [HelpArticleTargetRole::All],
        };
    }
}
