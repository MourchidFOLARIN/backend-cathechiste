<?php

namespace App\Models;

use App\Enums\AssignmentType;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'username',
    'email',
    'password',
    'role',
    'is_active',
    'must_change_password',
    'last_login_at',
    'deactivated_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public function catechumen(): HasOne
    {
        return $this->hasOne(Catechumen::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->assignments()->where('is_active', true);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isCatechumene(): bool
    {
        return $this->role === UserRole::Catechumene;
    }

    public function isCatechiste(): bool
    {
        return $this->role === UserRole::Catechiste;
    }

    public function isResponsableLocal(): bool
    {
        return $this->role === UserRole::ResponsableLocal;
    }

    public function isCurePrincipal(): bool
    {
        return $this->role === UserRole::CurePrincipal;
    }

    public function isDirecteurParoissial(): bool
    {
        return $this->role === UserRole::DirecteurParoissial;
    }

    public function isAdminTechnique(): bool
    {
        return $this->role === UserRole::AdminTechnique;
    }

    /**
     * @return list<int>
     */
    public function assignedClassIds(?int $yearId = null): array
    {
        return $this->activeAssignments()
            ->where('type', AssignmentType::Catechiste)
            ->when($yearId, fn ($query) => $query->where('catechesis_year_id', $yearId))
            ->whereNotNull('catechesis_class_id')
            ->pluck('catechesis_class_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @return list<int>
     */
    public function assignedSiteIds(?int $yearId = null): array
    {
        return $this->activeAssignments()
            ->where('type', AssignmentType::ResponsableLocal)
            ->when($yearId, fn ($query) => $query->where('catechesis_year_id', $yearId))
            ->whereNotNull('site_id')
            ->pluck('site_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
