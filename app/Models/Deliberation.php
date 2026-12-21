<?php

namespace App\Models;

use App\Enums\Decision;
use Database\Factories\DeliberationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'enrollment_id',
    'catechesis_year_id',
    'catechesis_class_id',
    'decision_automatique',
    'decision_comite',
    'committee_reason',
    'committee_meeting_on',
    'committee_recorded_by',
    'committee_recorded_at',
    'decision_cure',
    'cure_reason',
    'cure_recorded_by',
    'cure_recorded_at',
    'decision_finale',
    'finalized_at',
])]
class Deliberation extends Model
{
    /** @use HasFactory<DeliberationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision_automatique' => Decision::class,
            'decision_comite' => Decision::class,
            'decision_cure' => Decision::class,
            'decision_finale' => Decision::class,
            'committee_meeting_on' => 'date',
            'committee_recorded_at' => 'datetime',
            'cure_recorded_at' => 'datetime',
            'finalized_at' => 'datetime',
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

    public function catechesisClass(): BelongsTo
    {
        return $this->belongsTo(CatechesisClass::class);
    }

    public function committeeRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'committee_recorded_by');
    }

    public function cureRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cure_recorded_by');
    }
}
