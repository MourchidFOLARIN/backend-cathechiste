<?php

namespace App\Models;

use App\Enums\CatechesisYearStatus;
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

    public function settingsAreFrozen(): bool
    {
        return $this->settings_frozen_at !== null || $this->status->settingsAreFrozen();
    }
}
