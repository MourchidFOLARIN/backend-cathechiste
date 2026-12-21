<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
