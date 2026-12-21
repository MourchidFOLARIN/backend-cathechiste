<?php

namespace App\Policies;

use App\Models\CatechesisClass;
use App\Models\Catechumen;
use App\Models\User;
use App\Services\AccessScope;

class CatechumenPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, Catechumen $catechumen): bool
    {
        return $this->accessScope->canViewCatechumen($user, $catechumen);
    }

    public function create(User $user): bool
    {
        return $user->isCatechiste() || $user->isCurePrincipal();
    }

    public function createInClass(User $user, CatechesisClass $class): bool
    {
        if ($user->isCurePrincipal()) {
            return true;
        }

        return $user->isCatechiste() && $this->accessScope->canViewClass($user, $class);
    }

    public function update(User $user, Catechumen $catechumen): bool
    {
        if ($user->isCatechumene()) {
            return false;
        }

        if ($user->isCurePrincipal()) {
            return true;
        }

        return $user->isCatechiste() && $this->accessScope->canViewCatechumen($user, $catechumen);
    }

    public function checkDuplicate(User $user): bool
    {
        return $user->isCatechiste() || $user->isCurePrincipal() || $user->isResponsableLocal();
    }
}
