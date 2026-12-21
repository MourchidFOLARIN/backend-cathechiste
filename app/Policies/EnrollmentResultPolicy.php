<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\EnrollmentResult;
use App\Models\User;
use App\Services\AccessScope;

class EnrollmentResultPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, EnrollmentResult $enrollmentResult): bool
    {
        $enrollmentResult->loadMissing('enrollment.catechumen');

        return $this->accessScope->canViewEnrollment($user, $enrollmentResult->enrollment);
    }

    public function viewEnrollment(User $user, Enrollment $enrollment): bool
    {
        return $this->accessScope->canViewEnrollment($user, $enrollment);
    }

    public function recalculate(User $user): bool
    {
        return $user->isCurePrincipal() || $user->isDirecteurParoissial() || $user->isResponsableLocal();
    }
}
