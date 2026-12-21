<?php

namespace App\Policies;

use App\Models\Site;
use App\Models\User;
use App\Services\AccessScope;

class SitePolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, Site $site): bool
    {
        return $this->accessScope->canViewSite($user, $site);
    }

    public function create(User $user): bool
    {
        return $user->isCurePrincipal();
    }

    public function update(User $user, Site $site): bool
    {
        return $user->isCurePrincipal();
    }

    public function delete(User $user, Site $site): bool
    {
        return $user->isCurePrincipal();
    }
}
