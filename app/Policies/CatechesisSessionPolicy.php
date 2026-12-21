<?php

namespace App\Policies;

use App\Models\CatechesisClass;
use App\Models\CatechesisSession;
use App\Models\User;
use App\Services\AccessScope;

class CatechesisSessionPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, CatechesisSession $catechesisSession): bool
    {
        return $this->accessScope->canViewSession($user, $catechesisSession);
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

    public function update(User $user, CatechesisSession $catechesisSession): bool
    {
        if ($user->isCurePrincipal()) {
            return true;
        }

        return $user->isCatechiste() && $this->accessScope->canViewSession($user, $catechesisSession);
    }

    public function delete(User $user, CatechesisSession $catechesisSession): bool
    {
        return $this->update($user, $catechesisSession);
    }
}
