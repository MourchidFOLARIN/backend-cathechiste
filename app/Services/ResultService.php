<?php

namespace App\Services;

use App\Enums\CatechesisYearStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\EvaluationStatus;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\CatechesisSession;
use App\Models\CatechesisYear;
use App\Models\Enrollment;
use App\Models\EnrollmentResult;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\Mass;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ResultService
{
    public function __construct(
        private AccessScope $accessScope,
        private ResultCalculator $calculator,
        private EvaluationService $evaluationService,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @return Collection<int, EnrollmentResult>
     */
    public function list(
        User $user,
        ?int $yearId = null,
        ?int $classId = null,
        ?int $siteId = null,
        ?int $levelId = null,
        ?int $enrollmentId = null,
        bool $simulation = false,
    ): Collection {
        $enrollments = $this->enrollments($user, $yearId, $classId, $siteId, $levelId, $enrollmentId);

        return $enrollments->map(function (Enrollment $enrollment) use ($simulation) {
            return $this->resultFor($enrollment, official: ! $simulation && $this->shouldUseOfficial($enrollment));
        })->values();
    }

    public function show(User $user, Enrollment $enrollment, bool $simulation = false): EnrollmentResult
    {
        if (! $this->accessScope->canViewEnrollment($user, $enrollment)) {
            abort(403);
        }

        return $this->resultFor($enrollment, official: ! $simulation && $this->shouldUseOfficial($enrollment));
    }

    /**
     * @return Collection<int, EnrollmentResult>
     */
    public function recalculate(
        User $actor,
        ?int $yearId = null,
        ?int $classId = null,
        ?int $siteId = null,
        ?int $levelId = null,
        ?int $enrollmentId = null,
        bool $official = false,
        ?string $reason = null,
    ): Collection {
        $enrollments = $this->enrollments($actor, $yearId, $classId, $siteId, $levelId, $enrollmentId);

        $results = $enrollments->map(function (Enrollment $enrollment) use ($official) {
            $enrollment->loadMissing('year');

            if ($enrollment->year->isClosed()) {
                throw ValidationException::withMessages([
                    'catechesis_year_id' => ['Les résultats d\'une année clôturée ne peuvent plus être recalculés (RG-03).'],
                ]);
            }

            return $this->persist($enrollment, $official || $this->shouldUseOfficial($enrollment));
        })->values();

        $this->auditLogger->log('results.recalculated', $actor, $enrollments->first()?->year, $reason, [
            'count' => $results->count(),
            'official' => $official,
        ]);

        return $results;
    }

    public function persistOfficialForYear(CatechesisYear $year): void
    {
        Enrollment::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->with(['catechesisClass.level', 'catechesisClass.site', 'year', 'catechumen'])
            ->orderBy('id')
            ->each(fn (Enrollment $enrollment) => $this->persist($enrollment, true));
    }

    public function persist(Enrollment $enrollment, bool $official): EnrollmentResult
    {
        $payload = $this->compute($enrollment);

        return EnrollmentResult::query()->updateOrCreate(
            ['enrollment_id' => $enrollment->id],
            [
                'catechesis_year_id' => $enrollment->catechesis_year_id,
                'weighted_average' => $payload['weighted_average'],
                'attendance_rate' => $payload['attendance_rate'],
                'session_rate' => $payload['session_rate'],
                'mass_rate' => $payload['mass_rate'],
                'decision_automatique' => $payload['decision_automatique'],
                'detail' => $payload['detail'],
                'is_official' => $official,
                'calculated_at' => now(),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function compute(Enrollment $enrollment): array
    {
        $enrollment->loadMissing(['catechesisClass.level', 'catechesisClass.site', 'year', 'catechumen']);

        $rules = $this->rulesFor($enrollment);
        $grades = $this->gradesFor($enrollment);
        $attendances = $this->attendancesFor($enrollment);

        $computed = $this->calculator->calculate($grades, $attendances, $rules);
        $computed['detail']['enrollment_id'] = $enrollment->id;
        $computed['detail']['catechumen'] = [
            'id' => $enrollment->catechumen_id,
            'name' => trim(($enrollment->catechumen?->last_name ?? '').' '.($enrollment->catechumen?->first_names ?? '')),
        ];
        $computed['detail']['class'] = [
            'id' => $enrollment->catechesis_class_id,
            'name' => $enrollment->snapshot_class_name ?: $enrollment->catechesisClass?->name,
            'site' => $enrollment->snapshot_site_name ?: $enrollment->catechesisClass?->site?->name,
            'level' => $enrollment->snapshot_level_name ?: $enrollment->catechesisClass?->level?->name,
        ];

        return $computed;
    }

    /**
     * @return array{min_average: float, min_attendance_rate: float, session_weight: float, mass_weight: float, excused_absence_rule: string, evaluation_absence_rule: string}
     */
    public function rulesFor(Enrollment $enrollment): array
    {
        $enrollment->loadMissing('year');

        return [
            'min_average' => (float) $enrollment->frozen_min_average,
            'min_attendance_rate' => (float) $enrollment->frozen_min_attendance_rate,
            'session_weight' => (float) $enrollment->frozen_session_weight,
            'mass_weight' => (float) $enrollment->frozen_mass_weight,
            'excused_absence_rule' => $enrollment->frozen_excused_absence_rule?->value
                ?? $enrollment->year?->excused_absence_rule?->value
                ?? config('catechesis.defaults.excused_absence_rule'),
            'evaluation_absence_rule' => $enrollment->frozen_evaluation_absence_rule?->value
                ?? $enrollment->year?->evaluation_absence_rule?->value
                ?? config('catechesis.defaults.evaluation_absence_rule'),
        ];
    }

    private function resultFor(Enrollment $enrollment, bool $official): EnrollmentResult
    {
        $enrollment->loadMissing(['year', 'result', 'catechumen', 'catechesisClass.site', 'catechesisClass.level', 'deliberation']);

        if ($enrollment->year->isClosed() && $enrollment->result !== null) {
            return $enrollment->result->setRelation('enrollment', $enrollment);
        }

        if ($official && $enrollment->result?->is_official) {
            return $enrollment->result->setRelation('enrollment', $enrollment);
        }

        $result = $this->persist($enrollment, $official);
        $result->setRelation('enrollment', $enrollment);

        return $result;
    }

    private function shouldUseOfficial(Enrollment $enrollment): bool
    {
        $enrollment->loadMissing('year');

        return in_array($enrollment->year->status, [
            CatechesisYearStatus::EnDeliberation,
            CatechesisYearStatus::Cloturee,
        ], true);
    }

    /**
     * @return Collection<int, Enrollment>
     */
    private function enrollments(
        User $user,
        ?int $yearId,
        ?int $classId,
        ?int $siteId,
        ?int $levelId,
        ?int $enrollmentId,
    ): Collection {
        return $this->accessScope->constrainEnrollments(Enrollment::query(), $user)
            ->with(['catechumen', 'catechesisClass.site', 'catechesisClass.level', 'year', 'result', 'deliberation'])
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
            ->when($yearId, fn ($query) => $query->where('catechesis_year_id', $yearId))
            ->when($classId, fn ($query) => $query->where('catechesis_class_id', $classId))
            ->when($enrollmentId, fn ($query) => $query->whereKey($enrollmentId))
            ->when($siteId, fn ($query) => $query->whereHas('catechesisClass', fn ($class) => $class->where('site_id', $siteId)))
            ->when($levelId, fn ($query) => $query->whereHas('catechesisClass', fn ($class) => $class->where('level_id', $levelId)))
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<array{evaluation_id: int, title: string, score: float|null, max_score: float, coefficient: float, status: string}>
     */
    private function gradesFor(Enrollment $enrollment): array
    {
        $evaluations = Evaluation::query()
            ->where('catechesis_year_id', $enrollment->catechesis_year_id)
            ->where('status', EvaluationStatus::Planned)
            ->with(['classes', 'levels'])
            ->orderBy('held_on')
            ->orderBy('id')
            ->get()
            ->filter(function (Evaluation $evaluation) use ($enrollment) {
                return collect($this->evaluationService->concernedClasses($evaluation))
                    ->contains(fn ($class) => $class->id === $enrollment->catechesis_class_id);
            });

        $grades = Grade::query()
            ->where('enrollment_id', $enrollment->id)
            ->whereIn('evaluation_id', $evaluations->pluck('id'))
            ->get()
            ->keyBy('evaluation_id');

        return $evaluations->map(function (Evaluation $evaluation) use ($grades, $enrollment) {
            $grade = $grades->get($evaluation->id);

            if ($grade === null) {
                return null;
            }

            return [
                'evaluation_id' => $evaluation->id,
                'title' => $evaluation->title,
                'score' => $grade->score !== null ? (float) $grade->score : null,
                'max_score' => (float) $evaluation->max_score,
                'coefficient' => (float) ($evaluation->coefficient ?: $enrollment->frozen_default_coefficient),
                'status' => $grade->status->value,
            ];
        })->filter()->values()->all();
    }

    /**
     * @return list<array{kind: string, status: string}>
     */
    private function attendancesFor(Enrollment $enrollment): array
    {
        $sessionIds = CatechesisSession::query()
            ->where('catechesis_class_id', $enrollment->catechesis_class_id)
            ->where('status', '!=', SessionStatus::Cancelled)
            ->pluck('id');

        $massIds = Mass::query()
            ->where('catechesis_year_id', $enrollment->catechesis_year_id)
            ->where('site_id', $enrollment->catechesisClass->site_id)
            ->pluck('id');

        return Attendance::query()
            ->where('enrollment_id', $enrollment->id)
            ->where(function ($query) use ($sessionIds, $massIds): void {
                $query->whereIn('catechesis_session_id', $sessionIds)
                    ->orWhereIn('mass_id', $massIds);
            })
            ->get()
            ->map(fn (Attendance $attendance) => [
                'kind' => $attendance->catechesis_session_id ? 'session' : 'mass',
                'status' => $attendance->status->value,
            ])
            ->all();
    }
}
