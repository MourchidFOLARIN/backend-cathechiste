<?php

namespace App\Models;

use Database\Factories\SiteValidationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'catechesis_year_id',
    'site_id',
    'validated_by',
    'validated_at',
])]
class SiteValidation extends Model
{
    /** @use HasFactory<SiteValidationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'validated_at' => 'datetime',
        ];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'catechesis_year_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
