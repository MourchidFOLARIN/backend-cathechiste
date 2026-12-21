<?php

namespace App\Policies;

use App\Models\CatechesisClass;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\AccessScope;

class EnrollmentPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, Enrollment $enrollment): bool
    {
        return $this->accessScope->canViewEnrollment($user, $enrollment);
    }

    public function create(User $user): bool
    {
        return $user->isCatechiste() || $user->isCurePrincipal();
    }

    public function transfer(User $user, Enrollment $enrollment): bool
    {
        if ($user->isCatechumene() || $user->isAdminTechnique() || $user->isDirecteurParoissial()) {
            return false;
        }

        if ($user->isCurePrincipal()) {
            return true;
        }

        if ($user->isResponsableLocal()) {
            $siteId = $enrollment->catechesisClass?->site_id
                ?? $enrollment->catechesisClass()->value('site_id');

            return $siteId !== null && in_array((int) $siteId, $user->assignedSiteIds(), true);
        }

        return $user->isCatechiste() && $this->accessScope->canViewEnrollment($user, $enrollment);
    }

    public function transferToClass(User $user, Enrollment $enrollment, CatechesisClass $destination): bool
    {
        if (! $this->transfer($user, $enrollment)) {
            return false;
        }

        if ($user->isCurePrincipal() || $user->isResponsableLocal()) {
            return true;
        }

        return $this->accessScope->canViewClass($user, $destination);
    }
}
