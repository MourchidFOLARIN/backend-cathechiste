<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\EvaluationStatus;
use App\Enums\GradeStatus;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class GradeService
{
    public function __construct(
        private YearWriteGuard $yearWriteGuard,
        private AuditLogger $auditLogger,
        private ConflictResolver $conflictResolver,
        private EvaluationService $evaluationService,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{grade: Grade, created: bool, conflict: bool}
     */
    public function upsert(User $actor, array $attributes, ?string $reason = null): array
    {
        $evaluation = Evaluation::query()->with('year')->findOrFail($attributes['evaluation_id']);
        $enrollment = Enrollment::query()->with(['year', 'catechesisClass'])->findOrFail($attributes['enrollment_id']);
        $this->assertWritable($evaluation, $enrollment);
        $this->assertScore($evaluation, $attributes);

        $existing = $this->findExisting($attributes, $evaluation, $enrollment);

        if ($existing !== null) {
            return $this->applyExisting($actor, $existing, $evaluation, $attributes, $reason);
        }

        $grade = Grade::query()->create([
            'evaluation_id' => $evaluation->id,
            'enrollment_id' => $enrollment->id,
            'score' => $this->scoreFor($attributes),
            'status' => $attributes['status'] ?? GradeStatus::Graded,
            'recorded_by' => $actor->id,
            'client_uuid' => $attributes['client_uuid'] ?? null,
            'client_updated_at' => $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null),
        ]);

        $this->auditLogger->log('grade.created', $actor, $grade, $reason);

        return [
            'grade' => $grade->load(['evaluation', 'enrollment.catechumen']),
            'created' => true,
            'conflict' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $actor, Grade $grade, array $attributes, string $reason): Grade
    {
        $grade->loadMissing(['evaluation.year', 'enrollment.year', 'enrollment.catechesisClass']);
        $this->assertWritable($grade->evaluation, $grade->enrollment);
        $this->assertScore($grade->evaluation, $attributes + [
            'status' => $attributes['status'] ?? $grade->status->value,
            'score' => array_key_exists('score', $attributes) ? $attributes['score'] : $grade->score,
        ]);

        $before = $this->storedPayload($grade);

        $grade->fill([
            'status' => $attributes['status'] ?? $grade->status,
            'score' => $this->scoreFor([
                'status' => $attributes['status'] ?? $grade->status->value,
                'score' => array_key_exists('score', $attributes) ? $attributes['score'] : $grade->score,
            ]),
            'client_updated_at' => $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null),
        ])->save();

        $this->auditLogger->log('grade.updated', $actor, $grade, $reason, [
            'before' => $before,
            'after' => $this->storedPayload($grade->fresh()),
        ]);

        return $grade->fresh(['evaluation', 'enrollment.catechumen']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function findExisting(array $attributes, Evaluation $evaluation, Enrollment $enrollment): ?Grade
    {
        if (! empty($attributes['client_uuid'])) {
            $byUuid = Grade::query()->where('client_uuid', $attributes['client_uuid'])->first();

            if ($byUuid !== null) {
                return $byUuid;
            }
        }

        return Grade::query()
            ->where('evaluation_id', $evaluation->id)
            ->where('enrollment_id', $enrollment->id)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{grade: Grade, created: bool, conflict: bool}
     */
    private function applyExisting(User $actor, Grade $existing, Evaluation $evaluation, array $attributes, ?string $reason): array
    {
        $existing->loadMissing(['evaluation.year', 'enrollment.year', 'enrollment.catechesisClass']);
        $this->assertWritable($existing->evaluation, $existing->enrollment);

        $incomingAt = $this->conflictResolver->timestamp($attributes['client_updated_at'] ?? null);
        $incomingPayload = [
            'status' => $attributes['status'] ?? $existing->status->value,
            'score' => $this->scoreFor([
                'status' => $attributes['status'] ?? $existing->status->value,
                'score' => array_key_exists('score', $attributes) ? $attributes['score'] : $existing->score,
            ]),
        ];
        $storedPayload = $this->storedPayload($existing);

        if ($this->payloadsMatch($incomingPayload, $storedPayload)) {
            return [
                'grade' => $existing->load(['evaluation', 'enrollment.catechumen']),
                'created' => false,
                'conflict' => false,
            ];
        }

        if ($reason === null || trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => ['Le motif est obligatoire pour modifier une note après la saisie initiale (RG-04).'],
            ]);
        }

        $this->assertScore($evaluation, $incomingPayload);

        $incomingWins = $this->conflictResolver->incomingWins($existing->client_updated_at, $incomingAt);

        $this->conflictResolver->record(
            $actor,
            'grade',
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
                'score' => $incomingPayload['score'],
                'client_updated_at' => $incomingAt,
                'client_uuid' => $attributes['client_uuid'] ?? $existing->client_uuid,
            ])->save();

            $this->auditLogger->log('grade.updated', $actor, $existing, $reason, [
                'before' => $storedPayload,
                'after' => $incomingPayload,
                'conflict' => true,
            ]);
        }

        return [
            'grade' => $existing->fresh(['evaluation', 'enrollment.catechumen']),
            'created' => false,
            'conflict' => true,
        ];
    }

    private function assertWritable(Evaluation $evaluation, Enrollment $enrollment): void
    {
        $evaluation->loadMissing('year');
        $this->yearWriteGuard->assertWritable($evaluation->year, 'evaluation_id');

        if ($evaluation->status === EvaluationStatus::Cancelled) {
            throw ValidationException::withMessages([
                'evaluation_id' => ['Impossible de saisir une note pour une évaluation annulée.'],
            ]);
        }

        if ($enrollment->status !== EnrollmentStatus::Active) {
            throw ValidationException::withMessages([
                'enrollment_id' => ['Seule une inscription active peut recevoir une note.'],
            ]);
        }

        if ($enrollment->catechesis_year_id !== $evaluation->catechesis_year_id) {
            throw ValidationException::withMessages([
                'enrollment_id' => ['L\'inscription n\'appartient pas à l\'année de l\'évaluation.'],
            ]);
        }

        $concernedIds = collect($this->evaluationService->concernedClasses($evaluation))->pluck('id');

        if (! $concernedIds->contains($enrollment->catechesis_class_id)) {
            throw ValidationException::withMessages([
                'enrollment_id' => ['Cette inscription n\'est pas concernée par l\'évaluation.'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assertScore(Evaluation $evaluation, array $attributes): void
    {
        $status = ($attributes['status'] ?? GradeStatus::Graded->value);
        $status = $status instanceof GradeStatus ? $status : GradeStatus::from((string) $status);

        if ($status === GradeStatus::Absent) {
            return;
        }

        if (! array_key_exists('score', $attributes) || $attributes['score'] === null || $attributes['score'] === '') {
            throw ValidationException::withMessages([
                'score' => ['La note est obligatoire sauf en cas d\'absence à l\'évaluation.'],
            ]);
        }

        $score = (float) $attributes['score'];
        $max = (float) $evaluation->max_score;

        if ($score < 0 || $score > $max) {
            throw ValidationException::withMessages([
                'score' => ['La note doit être comprise entre 0 et '.$max.'.'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function scoreFor(array $attributes): ?float
    {
        $status = ($attributes['status'] ?? GradeStatus::Graded->value);
        $status = $status instanceof GradeStatus ? $status : GradeStatus::from((string) $status);

        if ($status === GradeStatus::Absent) {
            return null;
        }

        return isset($attributes['score']) ? (float) $attributes['score'] : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function storedPayload(Grade $grade): array
    {
        return [
            'status' => $grade->status->value,
            'score' => $grade->score !== null ? (float) $grade->score : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     */
    private function payloadsMatch(array $left, array $right): bool
    {
        return $left['status'] === $right['status']
            && (float) ($left['score'] ?? -1) === (float) ($right['score'] ?? -1)
            && (($left['score'] === null) === ($right['score'] === null));
    }
}
