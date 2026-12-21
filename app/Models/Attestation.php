<?php

namespace App\Models;

use Database\Factories\AttestationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'catechumen_id',
    'enrollment_id',
    'catechesis_year_id',
    'number',
    'snapshot',
    'pdf_base64',
    'generated_at',
])]
class Attestation extends Model
{
    /** @use HasFactory<AttestationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function catechumen(): BelongsTo
    {
        return $this->belongsTo(Catechumen::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(CatechesisYear::class, 'catechesis_year_id');
    }

    public function pdfBinary(): string
    {
        return (string) base64_decode($this->pdf_base64, true);
    }
}
