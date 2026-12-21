<?php

namespace App\Services;

use App\Enums\SessionStatus;
use App\Models\CatechesisClass;
use App\Models\CatechesisSession;
use App\Models\User;
use Illuminate\Support\Carbon;

class CatechesisSessionService
{
    public function __construct(
        private YearWriteGuard $yearWriteGuard,
        private AuditLogger $auditLogger,
        private ConflictResolver $conflictResolver,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{session: CatechesisSession, created: bool, conflict: bool}
     */
    public function upsert(User $actor, array $attributes, ?string $reason = null): array
    {
        $class = CatechesisClass::query()->with('year')->findOrFail($attributes['catechesis_class_id']);
        $this->yearWriteGuard->assertWritable($class->year, 'catechesis_class_id');

        $clientUuid = $attributes['client_uuid'] ?? null;
        $existing = $clientUuid
            ? CatechesisSession::query()->where('client_uuid', $clientUuid)->first()
            : null;

        if ($existing !== null) {
            return $this->applyExisting($actor, $existing, $attributes, $reason);
        }

        $session = CatechesisSession::query()->create([
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $class->catechesis_year_id,
            'held_on' => $attributes['held_on'],
            'theme' => $attributes['theme'] ?? null,
            'status' => $attributes['status'] ?? SessionStatus::Planned,
            'client_uuid' => $clientUuid,
            'client_updated_at' => $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null),
            'created_by' => $actor->id,
        ]);

        $this->auditLogger->log('session.created', $actor, $session, $reason);

        return [
            'session' => $session->load(['catechesisClass.site', 'catechesisClass.level', 'year']),
            'created' => true,
            'conflict' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $actor, CatechesisSession $session, array $attributes, ?string $reason = null): CatechesisSession
    {
        $session->loadMissing('year');
        $this->yearWriteGuard->assertWritable($session->year);

        $session->fill([
            'held_on' => $attributes['held_on'] ?? $session->held_on,
            'theme' => array_key_exists('theme', $attributes) ? $attributes['theme'] : $session->theme,
            'status' => $attributes['status'] ?? $session->status,
            'client_updated_at' => $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null),
        ])->save();

        $this->auditLogger->log('session.updated', $actor, $session, $reason);

        return $session->fresh(['catechesisClass.site', 'catechesisClass.level', 'year']);
    }

    public function delete(User $actor, CatechesisSession $session, ?string $reason = null): void
    {
        $session->loadMissing('year');
        $this->yearWriteGuard->assertWritable($session->year);

        $this->auditLogger->log('session.deleted', $actor, $session, $reason);
        $session->delete();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{session: CatechesisSession, created: bool, conflict: bool}
     */
    private function applyExisting(User $actor, CatechesisSession $existing, array $attributes, ?string $reason): array
    {
        $existing->loadMissing('year');
        $this->yearWriteGuard->assertWritable($existing->year);

        $incomingAt = $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null);
        $incomingPayload = $this->payload($attributes, $existing);
        $storedPayload = $this->storedPayload($existing);

        if ($incomingPayload === $storedPayload) {
            return [
                'session' => $existing->load(['catechesisClass.site', 'catechesisClass.level', 'year']),
                'created' => false,
                'conflict' => false,
            ];
        }

        $incomingWins = $this->conflictResolver->incomingWins($existing->client_updated_at, $incomingAt);

        $this->conflictResolver->record(
            $actor,
            'session',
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
                'theme' => $incomingPayload['theme'],
                'status' => $incomingPayload['status'],
                'client_updated_at' => $incomingAt,
            ])->save();

            $this->auditLogger->log('session.updated', $actor, $existing, $reason ?? 'Synchronisation hors-ligne', [
                'conflict' => true,
            ]);
        }

        return [
            'session' => $existing->fresh(['catechesisClass.site', 'catechesisClass.level', 'year']),
            'created' => false,
            'conflict' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function payload(array $attributes, CatechesisSession $existing): array
    {
        return [
            'held_on' => isset($attributes['held_on']) ? Carbon::parse($attributes['held_on'])->toDateString() : $existing->held_on?->toDateString(),
            'theme' => array_key_exists('theme', $attributes) ? $attributes['theme'] : $existing->theme,
            'status' => $attributes['status'] ?? $existing->status->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function storedPayload(CatechesisSession $session): array
    {
        return [
            'held_on' => $session->held_on?->toDateString(),
            'theme' => $session->theme,
            'status' => $session->status->value,
        ];
    }
}
