<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\AccessScope;

class AttendancePolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $this->accessScope->canViewAttendance($user, $attendance);
    }

    public function create(User $user): bool
    {
        return $user->isCatechiste() || $user->isCurePrincipal();
    }

    public function recordFor(User $user, Enrollment $enrollment): bool
    {
        if ($user->isCurePrincipal()) {
            return true;
        }

        return $user->isCatechiste() && $this->accessScope->canViewEnrollment($user, $enrollment);
    }

    public function update(User $user, Attendance $attendance): bool
    {
        if ($user->isCatechumene() || $user->isAdminTechnique() || $user->isDirecteurParoissial()) {
            return false;
        }

        if ($user->isCurePrincipal()) {
            return true;
        }

        if ($user->isResponsableLocal()) {
            $attendance->loadMissing('enrollment.catechesisClass');
            $siteId = $attendance->enrollment->catechesisClass?->site_id;

            return $siteId !== null && in_array((int) $siteId, $user->assignedSiteIds(), true);
        }

        return $user->isCatechiste() && $this->accessScope->canViewAttendance($user, $attendance);
    }

    public function viewIndicators(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }
}
