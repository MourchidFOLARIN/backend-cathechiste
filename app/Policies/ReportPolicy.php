<?php

namespace App\Policies;

use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\AccessScope;

class ReportPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user) && ! $user->isCatechumene();
    }

    public function viewBulletin(User $user, Enrollment $enrollment): bool
    {
        return $this->accessScope->canViewEnrollment($user, $enrollment);
    }

    public function viewHistory(User $user, Catechumen $catechumen): bool
    {
        return $this->accessScope->canViewCatechumen($user, $catechumen);
    }
}
