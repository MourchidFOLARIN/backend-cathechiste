<?php

namespace App\Policies;

use App\Models\User;
use App\Services\AccessScope;

class DashboardPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user) && ! $user->isCatechumene();
    }

    public function viewCure(User $user): bool
    {
        return $user->isCurePrincipal();
    }

    public function viewResponsableLocal(User $user): bool
    {
        return $user->isResponsableLocal();
    }

    public function viewCatechiste(User $user): bool
    {
        return $user->isCatechiste();
    }

    public function viewDirecteur(User $user): bool
    {
        return $user->isDirecteurParoissial();
    }
}
