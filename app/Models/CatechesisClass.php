<?php

namespace App\Models;

use Database\Factories\CatechesisClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['catechesis_year_id', 'site_id', 'level_id', 'name'])]
class CatechesisClass extends Model
{
    /** @use HasFactory<CatechesisClassFactory> */
    use HasFactory;

    public function year(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'catechesis_year_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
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

    public function validation(): HasOne
    {
        return $this->hasOne(ClassValidation::class);
    }
}
