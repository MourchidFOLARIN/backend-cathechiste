<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\CatechesisSession;
use App\Models\Enrollment;
use App\Models\Mass;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const CORRECTION_WINDOW_DAYS = 7;

    public function __construct(
        private YearWriteGuard $yearWriteGuard,
        private AuditLogger $auditLogger,
        private ConflictResolver $conflictResolver,
        private AccessScope $accessScope,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{attendance: Attendance, created: bool, conflict: bool}
     */
    public function upsert(User $actor, array $attributes, ?string $reason = null): array
    {
        $enrollment = Enrollment::query()->with(['year', 'catechesisClass'])->findOrFail($attributes['enrollment_id']);
        $this->assertEnrollmentWritable($enrollment);
        $event = $this->resolveEvent($attributes, $enrollment);

        $existing = $this->findExisting($attributes, $enrollment);

        if ($existing !== null) {
            return $this->applyExisting($actor, $existing, $attributes, $reason);
        }

        $this->assertJustification($attributes);

        $attendance = Attendance::query()->create([
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $event['session']?->id,
            'mass_id' => $event['mass']?->id,
            'status' => $attributes['status'],
            'justification_reason' => $this->justificationFor($attributes),
            'recorded_by' => $actor->id,
            'client_uuid' => $attributes['client_uuid'] ?? null,
            'client_updated_at' => $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null),
        ]);

        $this->auditLogger->log('attendance.created', $actor, $attendance, $reason);

        return [
            'attendance' => $attendance->load(['enrollment.catechumen', 'catechesisSession', 'mass']),
            'created' => true,
            'conflict' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $actor, Attendance $attendance, array $attributes, string $reason): Attendance
    {
        $attendance->loadMissing(['enrollment.year', 'enrollment.catechesisClass', 'catechesisSession', 'mass']);
        $this->assertEnrollmentWritable($attendance->enrollment);
        $this->assertCorrectionAllowed($actor, $attendance);
        $this->assertJustification($attributes + ['status' => $attributes['status'] ?? $attendance->status->value]);

        $before = $this->storedPayload($attendance);

        $attendance->fill([
            'status' => $attributes['status'] ?? $attendance->status,
            'justification_reason' => $this->justificationFor([
                'status' => $attributes['status'] ?? $attendance->status->value,
                'justification_reason' => array_key_exists('justification_reason', $attributes)
                    ? $attributes['justification_reason']
                    : $attendance->justification_reason,
            ]),
            'client_updated_at' => $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null),
        ])->save();

        $this->auditLogger->log('attendance.updated', $actor, $attendance, $reason, [
            'before' => $before,
            'after' => $this->storedPayload($attendance->fresh()),
        ]);

        return $attendance->fresh(['enrollment.catechumen', 'catechesisSession', 'mass']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function findExisting(array $attributes, Enrollment $enrollment): ?Attendance
    {
        if (! empty($attributes['client_uuid'])) {
            $byUuid = Attendance::query()->where('client_uuid', $attributes['client_uuid'])->first();

            if ($byUuid !== null) {
                return $byUuid;
            }
        }

        $query = Attendance::query()->where('enrollment_id', $enrollment->id);

        if (! empty($attributes['catechesis_session_id'])) {
            return $query->where('catechesis_session_id', $attributes['catechesis_session_id'])->first();
        }

        if (! empty($attributes['mass_id'])) {
            return $query->where('mass_id', $attributes['mass_id'])->first();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{attendance: Attendance, created: bool, conflict: bool}
     */
    private function applyExisting(User $actor, Attendance $existing, array $attributes, ?string $reason): array
    {
        $existing->loadMissing(['enrollment.year', 'enrollment.catechesisClass', 'catechesisSession', 'mass']);
        $this->assertEnrollmentWritable($existing->enrollment);

        $incomingAt = $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null);
        $incomingPayload = [
            'status' => $attributes['status'] ?? $existing->status->value,
            'justification_reason' => $this->justificationFor([
                'status' => $attributes['status'] ?? $existing->status->value,
                'justification_reason' => array_key_exists('justification_reason', $attributes)
                    ? $attributes['justification_reason']
                    : $existing->justification_reason,
            ]),
        ];
        $storedPayload = $this->storedPayload($existing);

        if ($incomingPayload === $storedPayload) {
            return [
                'attendance' => $existing->load(['enrollment.catechumen', 'catechesisSession', 'mass']),
                'created' => false,
                'conflict' => false,
            ];
        }

        if ($reason === null || trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => ['Le motif est obligatoire pour modifier une présence après la saisie initiale (RG-04).'],
            ]);
        }

        $this->assertCorrectionAllowed($actor, $existing);
        $this->assertJustification($incomingPayload);

        $incomingWins = $this->conflictResolver->incomingWins($existing->client_updated_at, $incomingAt);

        $this->conflictResolver->record(
            $actor,
            'attendance',
            $existing->id,
            $existing->client_uuid,
            $incomingWins ? $incomingPayload : $storedPayload,
            $incomingWins ? $storedPayload : $incomingPayload,
            $incomingWins ? $incomingAt : $existing->client_updated_at,
            $incomingWins ? $existing->client_updated_at : $incomingAt,
        );

        if ($incomingWins) {
            $existing->fill([
                'status' => $incomingPayload['status'],
                'justification_reason' => $incomingPayload['justification_reason'],
                'client_updated_at' => $incomingAt,
                'client_uuid' => $attributes['client_uuid'] ?? $existing->client_uuid,
            ])->save();

            $this->auditLogger->log('attendance.updated', $actor, $existing, $reason, [
                'before' => $storedPayload,
                'after' => $incomingPayload,
                'conflict' => true,
            ]);
        }

        return [
            'attendance' => $existing->fresh(['enrollment.catechumen', 'catechesisSession', 'mass']),
            'created' => false,
            'conflict' => true,
        ];
    }

    private function assertEnrollmentWritable(Enrollment $enrollment): void
    {
        $enrollment->loadMissing('year');
        $this->yearWriteGuard->assertWritable($enrollment->year, 'enrollment_id');

        if ($enrollment->status !== EnrollmentStatus::Active) {
            throw ValidationException::withMessages([
                'enrollment_id' => ['Seule une inscription active peut recevoir une présence.'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{session: ?CatechesisSession, mass: ?Mass}
     */
    private function resolveEvent(array $attributes, Enrollment $enrollment): array
    {
        $sessionId = $attributes['catechesis_session_id'] ?? null;
        $massId = $attributes['mass_id'] ?? null;

        if (($sessionId === null && $massId === null) || ($sessionId !== null && $massId !== null)) {
            throw ValidationException::withMessages([
                'catechesis_session_id' => ['Indiquez soit une séance, soit une messe.'],
            ]);
        }

        if ($sessionId !== null) {
            $session = CatechesisSession::query()->findOrFail($sessionId);

            if ($session->catechesis_class_id !== $enrollment->catechesis_class_id) {
                throw ValidationException::withMessages([
                    'catechesis_session_id' => ['La séance n\'appartient pas à la classe de l\'inscription.'],
                ]);
            }

            return ['session' => $session, 'mass' => null];
        }

        $mass = Mass::query()->findOrFail($massId);
        $enrollment->loadMissing('catechesisClass');

        if ($mass->site_id !== $enrollment->catechesisClass->site_id || $mass->catechesis_year_id !== $enrollment->catechesis_year_id) {
            throw ValidationException::withMessages([
                'mass_id' => ['La messe ne correspond pas au site ou à l\'année de l\'inscription.'],
            ]);
        }

        return ['session' => null, 'mass' => $mass];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assertJustification(array $attributes): void
    {
        $status = $attributes['status'] instanceof AttendanceStatus
            ? $attributes['status']
            : AttendanceStatus::from((string) $attributes['status']);

        if ($status === AttendanceStatus::Excused && blank($attributes['justification_reason'] ?? null)) {
            throw ValidationException::withMessages([
                'justification_reason' => ['Le motif est obligatoire pour une absence justifiée.'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function justificationFor(array $attributes): ?string
    {
        $status = $attributes['status'] instanceof AttendanceStatus
            ? $attributes['status']
            : AttendanceStatus::from((string) $attributes['status']);

        if ($status !== AttendanceStatus::Excused) {
            return null;
        }

        return $attributes['justification_reason'] ?? null;
    }

    private function assertCorrectionAllowed(User $actor, Attendance $attendance): void
    {
        if ($actor->isCurePrincipal() || $actor->isResponsableLocal()) {
            if ($actor->isResponsableLocal()) {
                $attendance->loadMissing('enrollment.catechesisClass');
                $siteId = $attendance->enrollment->catechesisClass?->site_id;

                if ($siteId === null || ! in_array((int) $siteId, $actor->assignedSiteIds(), true)) {
                    throw ValidationException::withMessages([
                        'attendance' => ['Cette présence est hors de votre périmètre.'],
                    ]);
                }
            }

            return;
        }

        $eventDate = $attendance->catechesisSession?->held_on ?? $attendance->mass?->held_on;

        if ($eventDate !== null && Carbon::parse($eventDate)->startOfDay()->diffInDays(now()->startOfDay()) > self::CORRECTION_WINDOW_DAYS) {
            throw ValidationException::withMessages([
                'attendance' => ['La correction n\'est plus possible après '.self::CORRECTION_WINDOW_DAYS.' jours. Demandez au responsable local ou au curé.'],
            ]);
        }

        if ($actor->isCatechiste() && ! $this->accessScope->canViewEnrollment($actor, $attendance->enrollment)) {
            throw ValidationException::withMessages([
                'attendance' => ['Cette présence est hors de votre périmètre.'],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function storedPayload(Attendance $attendance): array
    {
        return [
            'status' => $attendance->status->value,
            'justification_reason' => $attendance->justification_reason,
        ];
    }
}
