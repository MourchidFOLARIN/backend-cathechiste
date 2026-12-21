<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\CatechesisSession;
use App\Models\Grade;
use App\Models\Mass;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

class OfflineSyncService
{
    public function __construct(
        private CatechesisSessionService $sessionService,
        private MassService $massService,
        private AttendanceService $attendanceService,
        private GradeService $gradeService,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $operations
     * @return array{results: list<array<string, mixed>>}
     */
    public function sync(User $actor, array $operations): array
    {
        $results = [];

        foreach ($operations as $index => $operation) {
            try {
                $results[] = $this->apply($actor, $operation);
            } catch (ValidationException $exception) {
                $results[] = [
                    'index' => $index,
                    'client_uuid' => $operation['client_uuid'] ?? null,
                    'resource' => $operation['resource'] ?? null,
                    'status' => 'error',
                    'errors' => $exception->errors(),
                ];
            } catch (AuthorizationException $exception) {
                $results[] = [
                    'index' => $index,
                    'client_uuid' => $operation['client_uuid'] ?? null,
                    'resource' => $operation['resource'] ?? null,
                    'status' => 'forbidden',
                    'message' => $exception->getMessage() ?: 'Action non autorisée.',
                ];
            } catch (Throwable $exception) {
                report($exception);

                $results[] = [
                    'index' => $index,
                    'client_uuid' => $operation['client_uuid'] ?? null,
                    'resource' => $operation['resource'] ?? null,
                    'status' => 'error',
                    'message' => 'La synchronisation de cette saisie a échoué.',
                ];
            }
        }

        return ['results' => $results];
    }

    /**
     * @param  array<string, mixed>  $operation
     * @return array<string, mixed>
     */
    private function apply(User $actor, array $operation): array
    {
        $resource = (string) ($operation['resource'] ?? '');
        $payload = is_array($operation['payload'] ?? null) ? $operation['payload'] : [];
        $payload['client_uuid'] = $operation['client_uuid'] ?? ($payload['client_uuid'] ?? null);
        $payload['client_updated_at'] = $operation['client_updated_at'] ?? ($payload['client_updated_at'] ?? null);
        $reason = $operation['reason'] ?? ($payload['reason'] ?? null);

        return match ($resource) {
            'session' => $this->syncSession($actor, $payload, $reason),
            'mass' => $this->syncMass($actor, $payload, $reason),
            'attendance' => $this->syncAttendance($actor, $payload, $reason),
            'grade' => $this->syncGrade($actor, $payload, $reason),
            default => throw ValidationException::withMessages([
                'resource' => ['Ressource de synchronisation inconnue.'],
            ]),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function syncSession(User $actor, array $payload, ?string $reason): array
    {
        Gate::forUser($actor)->authorize('create', CatechesisSession::class);

        $result = $this->sessionService->upsert($actor, $payload, $reason);

        return $this->result('session', $payload['client_uuid'] ?? null, $result['created'], $result['conflict'], $result['session']->toArray());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function syncMass(User $actor, array $payload, ?string $reason): array
    {
        Gate::forUser($actor)->authorize('create', Mass::class);

        $result = $this->massService->upsert($actor, $payload, $reason);

        return $this->result('mass', $payload['client_uuid'] ?? null, $result['created'], $result['conflict'], $result['mass']->toArray());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function syncAttendance(User $actor, array $payload, ?string $reason): array
    {
        Gate::forUser($actor)->authorize('create', Attendance::class);

        $result = $this->attendanceService->upsert($actor, $payload, $reason);

        return $this->result('attendance', $payload['client_uuid'] ?? null, $result['created'], $result['conflict'], $result['attendance']->toArray());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function syncGrade(User $actor, array $payload, ?string $reason): array
    {
        Gate::forUser($actor)->authorize('create', Grade::class);

        $result = $this->gradeService->upsert($actor, $payload, $reason);

        return $this->result('grade', $payload['client_uuid'] ?? null, $result['created'], $result['conflict'], $result['grade']->toArray());
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private function result(string $resource, ?string $clientUuid, bool $created, bool $conflict, array $record): array
    {
        $status = 'applied';

        if ($conflict) {
            $status = 'conflict';
        } elseif (! $created) {
            $status = 'duplicate';
        }

        return [
            'client_uuid' => $clientUuid,
            'resource' => $resource,
            'status' => $status,
            'created' => $created,
            'conflict' => $conflict,
            'record' => $record,
        ];
    }
}
