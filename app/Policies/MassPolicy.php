<?php

namespace App\Policies;

use App\Models\Mass;
use App\Models\Site;
use App\Models\User;
use App\Services\AccessScope;

class MassPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, Mass $mass): bool
    {
        return $this->accessScope->canViewMass($user, $mass);
    }

    public function create(User $user): bool
    {
        return $user->isCurePrincipal()
            || $user->isDirecteurParoissial()
            || $user->isResponsableLocal()
            || $user->isCatechiste();
    }

    public function createOnSite(User $user, Site $site): bool
    {
        if ($user->isCurePrincipal() || $user->isDirecteurParoissial()) {
            return true;
        }

        return $this->create($user) && $this->accessScope->canViewSite($user, $site);
    }

    public function update(User $user, Mass $mass): bool
    {
        if ($user->isCurePrincipal() || $user->isDirecteurParoissial()) {
            return true;
        }

        return ($user->isResponsableLocal() || $user->isCatechiste())
            && $this->accessScope->canViewMass($user, $mass);
    }

    public function delete(User $user, Mass $mass): bool
    {
        return $this->update($user, $mass);
    }
}
