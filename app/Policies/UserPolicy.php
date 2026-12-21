<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canManageAccounts() || $user->isResponsableLocal();
    }

    public function view(User $actor, User $user): bool
    {
        if ($actor->id === $user->id) {
            return true;
        }

        if ($actor->role->canManageAccounts()) {
            return true;
        }

        return $actor->isResponsableLocal() && $this->isInResponsablePerimeter($actor, $user);
    }

    public function create(User $user): bool
    {
        return $user->role->canManageAccounts();
    }

    public function update(User $actor, User $user): bool
    {
        return $actor->role->canManageAccounts();
    }

    public function deactivate(User $actor, User $user): bool
    {
        if ($actor->id === $user->id) {
            return false;
        }

        return $actor->role->canManageAccounts();
    }

    public function resetPassword(User $actor, User $user): bool
    {
        if (! $actor->role->canResetPasswords()) {
            return false;
        }

        if ($actor->role->canManageAccounts()) {
            return true;
        }

        return $actor->isResponsableLocal() && $this->isInResponsablePerimeter($actor, $user);
    }

    private function isInResponsablePerimeter(User $responsable, User $target): bool
    {
        if ($target->hasRole(UserRole::Catechumene, UserRole::Catechiste, UserRole::ResponsableLocal) === false) {
            return false;
        }

        $siteIds = $responsable->assignedSiteIds();

        if ($target->isCatechiste()) {
            return $target->activeAssignments()
                ->whereHas('catechesisClass', fn ($query) => $query->whereIn('site_id', $siteIds))
                ->exists();
        }

        if ($target->isCatechumene()) {
            return $target->catechumen()
                ->whereHas('enrollments.catechesisClass', fn ($query) => $query->whereIn('site_id', $siteIds))
                ->exists();
        }

        return $target->id === $responsable->id;
    }
}
