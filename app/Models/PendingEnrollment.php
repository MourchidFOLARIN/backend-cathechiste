<?php

namespace App\Models;

use App\Enums\PendingEnrollmentKind;
use App\Enums\PendingEnrollmentStatus;
use Database\Factories\PendingEnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'catechumen_id',
    'source_enrollment_id',
    'source_year_id',
    'target_year_id',
    'target_level_id',
    'preferred_site_id',
    'kind',
    'status',
    'applied_enrollment_id',
])]
class PendingEnrollment extends Model
{
    /** @use HasFactory<PendingEnrollmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => PendingEnrollmentKind::class,
            'status' => PendingEnrollmentStatus::class,
        ];
    }

    public function catechumen(): BelongsTo
    {
        return $this->belongsTo(Catechumen::class);
    }

    public function sourceEnrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'source_enrollment_id');
    }

    public function sourceYear(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'source_year_id');
    }

    public function targetYear(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'target_year_id');
    }

    public function targetLevel(): BelongsTo
    {
        return $this->belongsTo(Level::class, 'target_level_id');
    }

    public function preferredSite(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'preferred_site_id');
    }

    public function appliedEnrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'applied_enrollment_id');
    }
}
