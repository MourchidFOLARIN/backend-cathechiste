<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\User;
use App\Services\AccessScope;

class GradePolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, Grade $grade): bool
    {
        return $this->accessScope->canViewGrade($user, $grade);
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

    public function update(User $user, Grade $grade): bool
    {
        if ($user->isCurePrincipal()) {
            return true;
        }

        return $user->isCatechiste() && $this->accessScope->canViewGrade($user, $grade);
    }
}
