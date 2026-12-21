<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;
use App\Services\AccessScope;

class AssignmentPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $user->isCurePrincipal()
            || $user->isDirecteurParoissial()
            || $user->isResponsableLocal()
            || $user->isCatechiste();
    }

    public function view(User $user, Assignment $assignment): bool
    {
        if ($user->isCurePrincipal() || $user->isDirecteurParoissial()) {
            return true;
        }

        if ($user->id === $assignment->user_id) {
            return true;
        }

        if ($user->isResponsableLocal()) {
            $siteId = $assignment->site_id ?? $assignment->catechesisClass?->site_id;

            return $siteId !== null && in_array((int) $siteId, $user->assignedSiteIds(), true);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isCurePrincipal();
    }

    public function update(User $user, Assignment $assignment): bool
    {
        return $user->isCurePrincipal();
    }

    public function delete(User $user, Assignment $assignment): bool
    {
        return $user->isCurePrincipal();
    }
}
