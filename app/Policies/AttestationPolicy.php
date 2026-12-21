<?php

namespace App\Policies;

use App\Models\Attestation;
use App\Models\User;
use App\Services\AccessScope;

class AttestationPolicy
{
    public function __construct(private AccessScope $accessScope) {}

    public function viewAny(User $user): bool
    {
        return $this->accessScope->canAccessPedagogy($user);
    }

    public function view(User $user, Attestation $attestation): bool
    {
        $attestation->loadMissing('catechumen');

        return $this->accessScope->canViewCatechumen($user, $attestation->catechumen);
    }

    public function download(User $user, Attestation $attestation): bool
    {
        return $this->view($user, $attestation);
    }
}
