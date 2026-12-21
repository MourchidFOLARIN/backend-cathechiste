<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\CatechesisClass;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AccessScope
{
    public function canAccessPedagogy(User $user): bool
    {
        return $user->role->hasPedagogicalAccess();
    }

    public function canViewAllPedagogy(User $user): bool
    {
        return $user->hasRole(UserRole::CurePrincipal, UserRole::DirecteurParoissial);
    }

    /**
     * @return list<int>|null Null means unrestricted pedagogical access.
     */
    public function visibleSiteIds(User $user): ?array
    {
        if (! $this->canAccessPedagogy($user)) {
            return [];
        }

        if ($this->canViewAllPedagogy($user)) {
            return null;
        }

        if ($user->isResponsableLocal()) {
            return $user->assignedSiteIds();
        }

        if ($user->isCatechiste()) {
            return CatechesisClass::query()
                ->whereIn('id', $user->assignedClassIds())
                ->pluck('site_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        if ($user->isCatechumene()) {
            $siteId = $user->catechumen?->enrollments()
                ->where('status', EnrollmentStatus::Active)
                ->with('catechesisClass')
                ->first()
                ?->catechesisClass
                ?->site_id;

            return $siteId ? [(int) $siteId] : [];
        }

        return [];
    }

    /**
     * @return list<int>|null Null means unrestricted pedagogical access.
     */
    public function visibleClassIds(User $user): ?array
    {
        if (! $this->canAccessPedagogy($user)) {
            return [];
        }

        if ($this->canViewAllPedagogy($user)) {
            return null;
        }

        if ($user->isCatechiste()) {
            return $user->assignedClassIds();
        }

        if ($user->isResponsableLocal()) {
            return CatechesisClass::query()
                ->whereIn('site_id', $user->assignedSiteIds())
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if ($user->isCatechumene()) {
            return Enrollment::query()
                ->where('status', EnrollmentStatus::Active)
                ->whereHas('catechumen', fn (Builder $query) => $query->where('user_id', $user->id))
                ->pluck('catechesis_class_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return [];
    }

    public function canViewSite(User $user, Site $site): bool
    {
        $ids = $this->visibleSiteIds($user);

        return $ids === null || in_array($site->id, $ids, true);
    }

    public function canViewClass(User $user, CatechesisClass $class): bool
    {
        $ids = $this->visibleClassIds($user);

        return $ids === null || in_array($class->id, $ids, true);
    }

    public function canViewCatechumen(User $user, Catechumen $catechumen): bool
    {
        if (! $this->canAccessPedagogy($user)) {
            return false;
        }

        if ($this->canViewAllPedagogy($user)) {
            return true;
        }

        if ($user->isCatechumene()) {
            return $catechumen->user_id === $user->id;
        }

        $classIds = $this->visibleClassIds($user) ?? [];

        return $catechumen->enrollments()
            ->whereIn('catechesis_class_id', $classIds)
            ->exists();
    }

    public function canViewEnrollment(User $user, Enrollment $enrollment): bool
    {
        if (! $this->canAccessPedagogy($user)) {
            return false;
        }

        if ($this->canViewAllPedagogy($user)) {
            return true;
        }

        if ($user->isCatechumene()) {
            return $enrollment->catechumen?->user_id === $user->id
                || $enrollment->catechumen()->where('user_id', $user->id)->exists();
        }

        $classIds = $this->visibleClassIds($user) ?? [];

        return in_array($enrollment->catechesis_class_id, $classIds, true);
    }

    public function constrainSites(Builder $query, User $user): Builder
    {
        $ids = $this->visibleSiteIds($user);

        if ($ids === null) {
            return $query;
        }

        return $query->whereIn('id', $ids);
    }

    public function constrainClasses(Builder $query, User $user): Builder
    {
        $ids = $this->visibleClassIds($user);

        if ($ids === null) {
            return $query;
        }

        return $query->whereIn('id', $ids);
    }

    public function constrainCatechumens(Builder $query, User $user): Builder
    {
        if (! $this->canAccessPedagogy($user)) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->canViewAllPedagogy($user)) {
            return $query;
        }

        if ($user->isCatechumene()) {
            return $query->where('user_id', $user->id);
        }

        $classIds = $this->visibleClassIds($user) ?? [];

        return $query->whereHas(
            'enrollments',
            fn (Builder $enrollments) => $enrollments->whereIn('catechesis_class_id', $classIds),
        );
    }

    public function constrainEnrollments(Builder $query, User $user): Builder
    {
        if (! $this->canAccessPedagogy($user)) {
            return $query->whereRaw('1 = 0');
        }

        if ($this->canViewAllPedagogy($user)) {
            return $query;
        }

        if ($user->isCatechumene()) {
            return $query->whereHas('catechumen', fn (Builder $catechumen) => $catechumen->where('user_id', $user->id));
        }

        $classIds = $this->visibleClassIds($user) ?? [];

        return $query->whereIn('catechesis_class_id', $classIds);
    }
}
