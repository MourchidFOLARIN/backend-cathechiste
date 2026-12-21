<?php

namespace App\Policies;

use App\Models\Deliberation;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\AccessScope;

class DeliberationPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $user->isCurePrincipal()
            || $user->isDirecteurParoissial()
            || $user->isResponsableLocal();
    }

    public function view(User $user, Deliberation $deliberation): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        $deliberation->loadMissing('enrollment.catechumen');

        return $this->accessScope->canViewEnrollment($user, $deliberation->enrollment);
    }

    public function open(User $user): bool
    {
        return $user->isDirecteurParoissial();
    }

    public function recordCommittee(User $user, Enrollment $enrollment): bool
    {
        return $user->isDirecteurParoissial() && $this->accessScope->canViewEnrollment($user, $enrollment);
    }

    public function recordCure(User $user, Enrollment $enrollment): bool
    {
        return $user->isCurePrincipal() && $this->accessScope->canViewEnrollment($user, $enrollment);
    }

    public function validate(User $user): bool
    {
        return $user->isCurePrincipal();
    }
}
