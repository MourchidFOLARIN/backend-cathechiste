<?php

namespace App\Models;

use Database\Factories\SyncConflictFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'resource_type',
    'resource_id',
    'client_uuid',
    'winning_payload',
    'losing_payload',
    'winning_client_updated_at',
    'losing_client_updated_at',
    'resolution',
])]
class SyncConflict extends Model
{
    /** @use HasFactory<SyncConflictFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'winning_payload' => 'array',
            'losing_payload' => 'array',
            'winning_client_updated_at' => 'datetime',
            'losing_client_updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
