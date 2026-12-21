<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\EvaluationAbsenceRule;
use App\Enums\ExcusedAbsenceRule;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'catechumen_id',
    'catechesis_class_id',
    'catechesis_year_id',
    'status',
    'frozen_min_average',
    'frozen_min_attendance_rate',
    'frozen_session_weight',
    'frozen_mass_weight',
    'frozen_default_coefficient',
    'frozen_excused_absence_rule',
    'frozen_evaluation_absence_rule',
    'snapshot_class_name',
    'snapshot_site_name',
    'snapshot_level_name',
    'snapshot_level_number',
    'snapshot_catechist_name',
    'snapshot_year_name',
    'bulletin_snapshot',
    'enrolled_at',
    'ended_at',
    'transferred_from_enrollment_id',
    'transfer_reason',
])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'frozen_min_average' => 'decimal:2',
            'frozen_min_attendance_rate' => 'decimal:2',
            'frozen_session_weight' => 'decimal:2',
            'frozen_mass_weight' => 'decimal:2',
            'frozen_default_coefficient' => 'decimal:2',
            'frozen_excused_absence_rule' => ExcusedAbsenceRule::class,
            'frozen_evaluation_absence_rule' => EvaluationAbsenceRule::class,
            'snapshot_level_number' => 'integer',
            'bulletin_snapshot' => 'array',
            'enrolled_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function catechumen(): BelongsTo
    {
        return $this->belongsTo(Catechumen::class);
    }

    public function catechesisClass(): BelongsTo
    {
        return $this->belongsTo(CatechesisClass::class);
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'catechesis_year_id');
    }

    public function transferredFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'transferred_from_enrollment_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function result(): HasOne
    {
        return $this->hasOne(EnrollmentResult::class);
    }

    public function deliberation(): HasOne
    {
        return $this->hasOne(Deliberation::class);
    }

    public function attestation(): HasOne
    {
        return $this->hasOne(Attestation::class);
    }
}
