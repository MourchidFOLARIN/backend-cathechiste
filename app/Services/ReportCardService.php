<?php

namespace App\Services;

use App\Enums\AssignmentType;
use App\Enums\EnrollmentStatus;
use App\Enums\EvaluationStatus;
use App\Enums\SessionStatus;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\CatechesisSession;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\Mass;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class ReportCardService
{
    public function __construct(
        private AccessScope $accessScope,
        private ResultService $resultService,
        private EvaluationService $evaluationService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forEnrollment(User $user, Enrollment $enrollment): array
    {
        if (! $this->accessScope->canViewEnrollment($user, $enrollment)) {
            abort(403);
        }

        return $this->build($enrollment);
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Enrollment $enrollment): array
    {
        $enrollment->loadMissing([
            'year',
            'catechumen',
            'catechesisClass.site',
            'catechesisClass.level',
            'result',
            'deliberation',
            'attestation',
        ]);

        if ($enrollment->year?->isClosed() && is_array($enrollment->bulletin_snapshot) && $enrollment->bulletin_snapshot !== []) {
            return $enrollment->bulletin_snapshot;
        }

        return $this->assemble($enrollment, fromSnapshot: (bool) $enrollment->year?->isClosed());
    }

    public function persistSnapshot(Enrollment $enrollment): void
    {
        $enrollment->forceFill([
            'bulletin_snapshot' => $this->assemble($enrollment->fresh([
                'year',
                'catechumen',
                'catechesisClass.site',
                'catechesisClass.level',
                'result',
                'deliberation',
                'attestation',
            ]) ?? $enrollment, fromSnapshot: true),
        ])->save();
    }

    public function persistSnapshotsForYear(int $yearId): void
    {
        Enrollment::query()
            ->where('catechesis_year_id', $yearId)
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
            ->orderBy('id')
            ->each(fn (Enrollment $enrollment) => $this->persistSnapshot($enrollment));
    }

    /**
     * @param  array<string, mixed>  $bulletin
     */
    public function pdf(array $bulletin): string
    {
        return Pdf::loadView('pdf.bulletin', [
            'parishName' => config('catechesis.parish_name'),
            'bulletin' => $bulletin,
        ])->setPaper('a4')->output();
    }

    /**
     * @return array<string, mixed>
     */
    private function assemble(Enrollment $enrollment, bool $fromSnapshot): array
    {
        $useFrozenIdentity = $fromSnapshot || filled($enrollment->snapshot_class_name);
        $result = $enrollment->result;

        if ($enrollment->year?->isClosed()) {
            if ($result === null) {
                abort(404, 'Aucun résultat officiel n\'est disponible pour cette année clôturée.');
            }
        } elseif ($result === null || ! $result->is_official) {
            $result = $this->resultService->persist($enrollment, official: (bool) $result?->is_official);
            $enrollment->setRelation('result', $result);
        }

        $detail = is_array($result->detail) ? $result->detail : [];
        $grades = $this->grades($enrollment, $detail, $useFrozenIdentity);
        $attendances = $this->attendances($enrollment, $useFrozenIdentity);

        $attestation = $enrollment->attestation;

        return [
            'enrollment_id' => $enrollment->id,
            'from_snapshot' => $fromSnapshot,
            'catechumen' => [
                'id' => $enrollment->catechumen_id,
                'last_name' => $enrollment->catechumen?->last_name,
                'first_names' => $enrollment->catechumen?->first_names,
                'birth_date' => $enrollment->catechumen?->birth_date?->toDateString(),
            ],
            'year' => [
                'id' => $enrollment->catechesis_year_id,
                'name' => $useFrozenIdentity
                    ? ($enrollment->snapshot_year_name ?: $enrollment->year?->name)
                    : $enrollment->year?->name,
                'status' => $enrollment->year?->status?->value,
            ],
            'class' => [
                'id' => $enrollment->catechesis_class_id,
                'name' => $useFrozenIdentity
                    ? ($enrollment->snapshot_class_name ?: $enrollment->catechesisClass?->name)
                    : $enrollment->catechesisClass?->name,
                'site_name' => $useFrozenIdentity
                    ? ($enrollment->snapshot_site_name ?: $enrollment->catechesisClass?->site?->name)
                    : $enrollment->catechesisClass?->site?->name,
                'level_name' => $useFrozenIdentity
                    ? ($enrollment->snapshot_level_name ?: $enrollment->catechesisClass?->level?->name)
                    : $enrollment->catechesisClass?->level?->name,
                'level_number' => $useFrozenIdentity
                    ? ($enrollment->snapshot_level_number ?: $enrollment->catechesisClass?->level?->number)
                    : $enrollment->catechesisClass?->level?->number,
                'catechist_name' => $useFrozenIdentity
                    ? ($enrollment->snapshot_catechist_name ?: $this->liveCatechistName($enrollment))
                    : $this->liveCatechistName($enrollment),
            ],
            'thresholds' => [
                'min_average' => (float) $enrollment->frozen_min_average,
                'min_attendance_rate' => (float) $enrollment->frozen_min_attendance_rate,
                'session_weight' => (float) $enrollment->frozen_session_weight,
                'mass_weight' => (float) $enrollment->frozen_mass_weight,
                'default_coefficient' => (float) $enrollment->frozen_default_coefficient,
                'excused_absence_rule' => $enrollment->frozen_excused_absence_rule?->value,
                'evaluation_absence_rule' => $enrollment->frozen_evaluation_absence_rule?->value,
            ],
            'grades' => $grades,
            'attendances' => $attendances,
            'weighted_average' => $result->weighted_average !== null ? (float) $result->weighted_average : null,
            'attendance_rate' => $result->attendance_rate !== null ? (float) $result->attendance_rate : null,
            'session_rate' => $result->session_rate !== null ? (float) $result->session_rate : null,
            'mass_rate' => $result->mass_rate !== null ? (float) $result->mass_rate : null,
            'decision_automatique' => $result->decision_automatique?->value,
            'decision_comite' => $enrollment->deliberation?->decision_comite?->value,
            'decision_cure' => $enrollment->deliberation?->decision_cure?->value,
            'decision_finale' => $enrollment->deliberation?->decision_finale?->value,
            'detail' => $detail,
            'attestation' => $attestation === null ? null : [
                'id' => $attestation->id,
                'number' => $attestation->number,
                'download_path' => '/api/attestations/'.$attestation->id.'/download',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $detail
     * @return list<array<string, mixed>>
     */
    private function grades(Enrollment $enrollment, array $detail, bool $useFrozenIdentity): array
    {
        $items = $detail['average']['items'] ?? null;

        if ($useFrozenIdentity && is_array($items) && $items !== []) {
            return array_values(array_map(function (array $item): array {
                return [
                    'evaluation_id' => $item['evaluation_id'] ?? null,
                    'title' => $item['title'] ?? null,
                    'status' => $item['status'] ?? null,
                    'score' => $item['score'] ?? null,
                    'max_score' => $item['max_score'] ?? 20,
                    'normalized_score' => $item['normalized_score'] ?? null,
                    'coefficient' => $item['coefficient'] ?? null,
                    'counted' => $item['counted'] ?? false,
                ];
            }, $items));
        }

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

            return [
                'evaluation_id' => $evaluation->id,
                'title' => $evaluation->title,
                'held_on' => $evaluation->held_on?->toDateString(),
                'status' => $grade?->status?->value,
                'score' => $grade?->score !== null ? (float) $grade->score : null,
                'max_score' => (float) $evaluation->max_score,
                'coefficient' => (float) ($evaluation->coefficient ?: $enrollment->frozen_default_coefficient),
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function attendances(Enrollment $enrollment, bool $useFrozenIdentity): array
    {
        $sessions = CatechesisSession::query()
            ->where('catechesis_class_id', $enrollment->catechesis_class_id)
            ->where('status', '!=', SessionStatus::Cancelled)
            ->orderBy('held_on')
            ->orderBy('id')
            ->get();

        $masses = Mass::query()
            ->where('catechesis_year_id', $enrollment->catechesis_year_id)
            ->where('site_id', $enrollment->catechesisClass?->site_id)
            ->orderBy('held_on')
            ->orderBy('id')
            ->get();

        $records = Attendance::query()
            ->where('enrollment_id', $enrollment->id)
            ->get();

        $sessionRows = $sessions->map(function (CatechesisSession $session) use ($records) {
            $attendance = $records->firstWhere('catechesis_session_id', $session->id);

            return [
                'id' => $session->id,
                'held_on' => $session->held_on?->toDateString(),
                'theme' => $session->theme,
                'status' => $attendance?->status?->value,
                'justification_reason' => $attendance?->justification_reason,
            ];
        })->values()->all();

        $massRows = $masses->map(function (Mass $mass) use ($records) {
            $attendance = $records->firstWhere('mass_id', $mass->id);

            return [
                'id' => $mass->id,
                'held_on' => $mass->held_on?->toDateString(),
                'label' => $mass->label,
                'status' => $attendance?->status?->value,
                'justification_reason' => $attendance?->justification_reason,
            ];
        })->values()->all();

        $result = $enrollment->result;

        return [
            'sessions' => $sessionRows,
            'masses' => $massRows,
            'session_rate' => $result?->session_rate !== null ? (float) $result->session_rate : null,
            'mass_rate' => $result?->mass_rate !== null ? (float) $result->mass_rate : null,
            'attendance_rate' => $result?->attendance_rate !== null ? (float) $result->attendance_rate : null,
            'frozen' => $useFrozenIdentity,
        ];
    }

    private function liveCatechistName(Enrollment $enrollment): ?string
    {
        $assignment = Assignment::query()
            ->where('catechesis_class_id', $enrollment->catechesis_class_id)
            ->where('catechesis_year_id', $enrollment->catechesis_year_id)
            ->where('type', AssignmentType::Catechiste)
            ->where('is_active', true)
            ->with('user')
            ->first();

        return $assignment?->user?->name;
    }

    /**
     * @param  Collection<int, Enrollment>  $enrollments
     * @return Collection<int, Enrollment>
     */
    public function visibleHistoryEnrollments(User $user, Collection $enrollments): Collection
    {
        return $enrollments
            ->filter(fn (Enrollment $enrollment) => $this->accessScope->canViewEnrollment($user, $enrollment))
            ->values();
    }
}
