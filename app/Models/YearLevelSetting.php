<?php

namespace App\Models;

use Database\Factories\YearLevelSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'catechesis_year_id',
    'level_id',
    'min_average',
    'min_attendance_rate',
    'session_weight',
    'mass_weight',
    'default_coefficient',
])]
class YearLevelSetting extends Model
{
    /** @use HasFactory<YearLevelSettingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_average' => 'decimal:2',
            'min_attendance_rate' => 'decimal:2',
            'session_weight' => 'decimal:2',
            'mass_weight' => 'decimal:2',
            'default_coefficient' => 'decimal:2',
        ];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'catechesis_year_id');
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }
}
