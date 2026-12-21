<?php

namespace App\Models;

use App\Enums\Sex;
use Database\Factories\CatechumenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'last_name',
    'first_names',
    'normalized_last_name',
    'birth_date',
    'birth_place',
    'sex',
    'guardian_contact',
    'email',
    'is_baptized',
    'baptism_date',
    'baptism_parish',
    'photo_path',
    'archived_at',
    'archived_from_enrollment_id',
])]
class Catechumen extends Model
{
    /** @use HasFactory<CatechumenFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'sex' => Sex::class,
            'is_baptized' => 'boolean',
            'baptism_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function activeEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class)->where('status', 'active')->latestOfMany();
    }

    public function attestations(): HasMany
    {
        return $this->hasMany(Attestation::class);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }
}
