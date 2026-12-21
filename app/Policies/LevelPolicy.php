<?php

namespace App\Policies;

use App\Models\Level;
use App\Models\User;
use App\Services\AccessScope;

class LevelPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, Level $level): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function create(User $user): bool
    {
        return $user->isCurePrincipal();
    }

    public function update(User $user, Level $level): bool
    {
        return $user->isCurePrincipal();
    }

    public function delete(User $user, Level $level): bool
    {
        return false;
    }
}
