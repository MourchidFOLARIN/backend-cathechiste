<?php

namespace App\Policies;

use App\Models\CatechesisClass;
use App\Models\User;
use App\Services\AccessScope;

class CatechesisClassPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, CatechesisClass $catechesisClass): bool
    {
        return $this->accessScope->canViewClass($user, $catechesisClass);
    }

    public function create(User $user): bool
    {
        return $user->isCurePrincipal();
    }

    public function update(User $user, CatechesisClass $catechesisClass): bool
    {
        $catechesisClass->loadMissing('year');

        return $user->isCurePrincipal() && ! $catechesisClass->year->isClosed();
    }

    public function delete(User $user, CatechesisClass $catechesisClass): bool
    {
        $catechesisClass->loadMissing('year');

        return $user->isCurePrincipal() && ! $catechesisClass->year->isClosed();
    }
}
