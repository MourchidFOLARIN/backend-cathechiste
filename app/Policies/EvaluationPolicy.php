<?php

namespace App\Policies;

use App\Models\Evaluation;
use App\Models\User;
use App\Services\AccessScope;

class EvaluationPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user) || $user->isAdminTechnique();
    }

    public function view(User $user, Evaluation $evaluation): bool
    {
        return $this->accessScope->canViewEvaluation($user, $evaluation);
    }

    public function create(User $user): bool
    {
        return $user->isDirecteurParoissial() || $user->isCurePrincipal() || $user->isAdminTechnique();
    }

    public function update(User $user, Evaluation $evaluation): bool
    {
        return $this->create($user);
    }

    public function cancel(User $user, Evaluation $evaluation): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Evaluation $evaluation): bool
    {
        return false;
    }
}
