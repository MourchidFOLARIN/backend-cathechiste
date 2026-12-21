<?php

namespace App\Models;

use App\Enums\SessionStatus;
use Database\Factories\CatechesisSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'catechesis_class_id',
    'catechesis_year_id',
    'held_on',
    'theme',
    'status',
    'client_uuid',
    'client_updated_at',
    'created_by',
])]
class CatechesisSession extends Model
{
    /** @use HasFactory<CatechesisSessionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_on' => 'date',
            'status' => SessionStatus::class,
            'client_updated_at' => 'datetime',
        ];
    }

    public function catechesisClass(): BelongsTo
    {
        return $this->belongsTo(CatechesisClass::class);
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'catechesis_year_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
