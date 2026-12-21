<?php

namespace App\Models;

use App\Enums\Decision;
use Database\Factories\EnrollmentResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'enrollment_id',
    'catechesis_year_id',
    'weighted_average',
    'attendance_rate',
    'session_rate',
    'mass_rate',
    'decision_automatique',
    'detail',
    'is_official',
    'calculated_at',
])]
class EnrollmentResult extends Model
{
    /** @use HasFactory<EnrollmentResultFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weighted_average' => 'decimal:2',
            'attendance_rate' => 'decimal:2',
            'session_rate' => 'decimal:2',
            'mass_rate' => 'decimal:2',
            'decision_automatique' => Decision::class,
            'detail' => 'array',
            'is_official' => 'boolean',
            'calculated_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'catechesis_year_id');
    }
}
