<?php

namespace App\Policies;

use App\Models\CatechesisYear;
use App\Models\User;
use App\Services\AccessScope;

class CatechesisYearPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, CatechesisYear $catechesisYear): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function create(User $user): bool
    {
        return $user->isDirecteurParoissial();
    }

    public function update(User $user, CatechesisYear $catechesisYear): bool
    {
        return $user->isDirecteurParoissial() && ! $catechesisYear->settingsAreFrozen();
    }

    public function configureSettings(User $user, CatechesisYear $catechesisYear): bool
    {
        return $user->isDirecteurParoissial() && ! $catechesisYear->settingsAreFrozen();
    }

    public function launch(User $user, CatechesisYear $catechesisYear): bool
    {
        return $user->isCurePrincipal();
    }

    public function openDeliberation(User $user, CatechesisYear $catechesisYear): bool
    {
        return $user->isDirecteurParoissial() && ! $catechesisYear->isClosed();
    }

    public function checkClosure(User $user, CatechesisYear $catechesisYear): bool
    {
        return $user->isCurePrincipal() || $user->isDirecteurParoissial();
    }

    public function close(User $user, CatechesisYear $catechesisYear): bool
    {
        return $user->isCurePrincipal() && ! $catechesisYear->isClosed();
    }

    public function delete(User $user, CatechesisYear $catechesisYear): bool
    {
        return false;
    }
}
