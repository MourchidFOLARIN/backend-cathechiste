<?php

namespace App\Services;

use App\Models\CatechesisYear;
use App\Models\Mass;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Carbon;

class MassService
{
    public function __construct(
        private YearWriteGuard $yearWriteGuard,
        private AuditLogger $auditLogger,
        private ConflictResolver $conflictResolver,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{mass: Mass, created: bool, conflict: bool}
     */
    public function upsert(User $actor, array $attributes, ?string $reason = null): array
    {
        $year = CatechesisYear::query()->findOrFail($attributes['catechesis_year_id']);
        $site = Site::query()->findOrFail($attributes['site_id']);
        $this->yearWriteGuard->assertWritable($year);

        $clientUuid = $attributes['client_uuid'] ?? null;
        $existing = $clientUuid
            ? Mass::query()->where('client_uuid', $clientUuid)->first()
            : null;

        if ($existing !== null) {
            return $this->applyExisting($actor, $existing, $attributes, $reason);
        }

        $mass = Mass::query()->create([
            'site_id' => $site->id,
            'catechesis_year_id' => $year->id,
            'held_on' => $attributes['held_on'],
            'label' => $attributes['label'],
            'client_uuid' => $clientUuid,
            'client_updated_at' => $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null),
            'created_by' => $actor->id,
        ]);

        $this->auditLogger->log('mass.created', $actor, $mass, $reason);

        return [
            'mass' => $mass->load(['site', 'year']),
            'created' => true,
            'conflict' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $actor, Mass $mass, array $attributes, ?string $reason = null): Mass
    {
        $mass->loadMissing('year');
        $this->yearWriteGuard->assertWritable($mass->year);

        $mass->fill([
            'held_on' => $attributes['held_on'] ?? $mass->held_on,
            'label' => $attributes['label'] ?? $mass->label,
            'client_updated_at' => $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null),
        ])->save();

        $this->auditLogger->log('mass.updated', $actor, $mass, $reason);

        return $mass->fresh(['site', 'year']);
    }

    public function delete(User $actor, Mass $mass, ?string $reason = null): void
    {
        $mass->loadMissing('year');
        $this->yearWriteGuard->assertWritable($mass->year);

        $this->auditLogger->log('mass.deleted', $actor, $mass, $reason);
        $mass->delete();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{mass: Mass, created: bool, conflict: bool}
     */
    private function applyExisting(User $actor, Mass $existing, array $attributes, ?string $reason): array
    {
        $existing->loadMissing('year');
        $this->yearWriteGuard->assertWritable($existing->year);

        $incomingAt = $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null);
        $incomingPayload = [
            'held_on' => isset($attributes['held_on']) ? Carbon::parse($attributes['held_on'])->toDateString() : $existing->held_on?->toDateString(),
            'label' => $attributes['label'] ?? $existing->label,
        ];
        $storedPayload = [
            'held_on' => $existing->held_on?->toDateString(),
            'label' => $existing->label,
        ];

        if ($incomingPayload === $storedPayload) {
            return [
                'mass' => $existing->load(['site', 'year']),
                'created' => false,
                'conflict' => false,
            ];
        }

        $incomingWins = $this->conflictResolver->incomingWins($existing->client_updated_at, $incomingAt);

        $this->conflictResolver->record(
            $actor,
            'mass',
            $existing->id,
            $existing->client_uuid,
            $incomingWins ? $incomingPayload : $storedPayload,
            $incomingWins ? $storedPayload : $incomingPayload,
            $incomingWins ? $incomingAt : $existing->client_updated_at,
            $incomingWins ? $existing->client_updated_at : $incomingAt,
        );

        if ($incomingWins) {
            $existing->fill([
                'held_on' => $incomingPayload['held_on'],
                'label' => $incomingPayload['label'],
                'client_updated_at' => $incomingAt,
            ])->save();

            $this->auditLogger->log('mass.updated', $actor, $existing, $reason ?? 'Synchronisation hors-ligne', [
                'conflict' => true,
            ]);
        }

        return [
            'mass' => $existing->fresh(['site', 'year']),
            'created' => false,
            'conflict' => true,
        ];
    }
}
