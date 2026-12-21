<?php

namespace App\Models;

use App\Enums\EvaluationStatus;
use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'catechesis_year_id',
    'title',
    'held_on',
    'max_score',
    'coefficient',
    'status',
    'created_by',
])]
class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_on' => 'date',
            'max_score' => 'decimal:2',
            'coefficient' => 'decimal:2',
            'status' => EvaluationStatus::class,
        ];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'catechesis_year_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function levels(): BelongsToMany
    {
        return $this->belongsToMany(Level::class, 'evaluation_level');
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(CatechesisClass::class, 'evaluation_catechesis_class');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}
