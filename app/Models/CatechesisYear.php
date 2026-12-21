<?php

namespace App\Models;

use App\Enums\CatechesisYearStatus;
use App\Enums\EvaluationAbsenceRule;
use App\Enums\ExcusedAbsenceRule;
use Database\Factories\CatechesisYearFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'starts_on',
    'ends_on',
    'status',
    'settings_frozen_at',
    'opened_at',
    'opened_by',
    'excused_absence_rule',
    'evaluation_absence_rule',
    'deliberation_opened_at',
    'parish_validated_at',
    'parish_validated_by',
    'closed_at',
    'closed_by',
])]
class CatechesisYear extends Model
{
    /** @use HasFactory<CatechesisYearFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => CatechesisYearStatus::class,
            'settings_frozen_at' => 'datetime',
            'opened_at' => 'datetime',
            'excused_absence_rule' => ExcusedAbsenceRule::class,
            'evaluation_absence_rule' => EvaluationAbsenceRule::class,
            'deliberation_opened_at' => 'datetime',
            'parish_validated_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function levelSettings(): HasMany
    {
        return $this->hasMany(YearLevelSetting::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(CatechesisClass::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CatechesisSession::class);
    }

    public function masses(): HasMany
    {
        return $this->hasMany(Mass::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(EnrollmentResult::class);
    }

    public function deliberations(): HasMany
    {
        return $this->hasMany(Deliberation::class);
    }

    public function classValidations(): HasMany
    {
        return $this->hasMany(ClassValidation::class);
    }

    public function siteValidations(): HasMany
    {
        return $this->hasMany(SiteValidation::class);
    }

    public function settingsAreFrozen(): bool
    {
        return $this->settings_frozen_at !== null || $this->status->settingsAreFrozen();
    }

    public function isClosed(): bool
    {
        return $this->status === CatechesisYearStatus::Cloturee;
    }
}
