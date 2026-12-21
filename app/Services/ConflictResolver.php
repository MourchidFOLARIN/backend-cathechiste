<?php

namespace App\Services;

use App\Models\SyncConflict;
use App\Models\User;
use Illuminate\Support\Carbon;

class ConflictResolver
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function timestamp(mixed $value): Carbon
    {
        if ($value instanceof Carbon) {
            return $value;
        }

        if (is_string($value) && $value !== '') {
            return Carbon::parse($value);
        }

        return now();
    }

    public function incomingWins(?Carbon $stored, Carbon $incoming): bool
    {
        if ($stored === null) {
            return true;
        }

        return $incoming->greaterThanOrEqualTo($stored);
    }

    /**
     * @param  array<string, mixed>  $winningPayload
     * @param  array<string, mixed>  $losingPayload
     */
    public function record(
        User $actor,
        string $resourceType,
        ?int $resourceId,
        ?string $clientUuid,
        array $winningPayload,
        array $losingPayload,
        mixed $winningAt,
        mixed $losingAt,
    ): SyncConflict {
        $conflict = SyncConflict::query()->create([
            'user_id' => $actor->id,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'client_uuid' => $clientUuid,
            'winning_payload' => $winningPayload,
            'losing_payload' => $losingPayload,
            'winning_client_updated_at' => $winningAt,
            'losing_client_updated_at' => $losingAt,
            'resolution' => 'latest_client_updated_at',
        ]);

        $this->auditLogger->log('sync.conflict', $actor, $conflict, 'Conflit hors-ligne : la saisie la plus récente est conservée.', [
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'client_uuid' => $clientUuid,
            'winning_payload' => $winningPayload,
            'losing_payload' => $losingPayload,
        ]);

        return $conflict;
    }
}
