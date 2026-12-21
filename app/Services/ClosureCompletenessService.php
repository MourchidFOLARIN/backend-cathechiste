<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\EvaluationStatus;
use App\Enums\SessionStatus;
use App\Models\CatechesisClass;
use App\Models\CatechesisSession;
use App\Models\CatechesisYear;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;

class ClosureCompletenessService
{
    public function __construct(private EvaluationService $evaluationService) {}

    /**
     * @return array{complete: bool, anomalies: list<array<string, mixed>>}
     */
    public function check(CatechesisYear $year): array
    {
        $anomalies = [
            ...$this->missingGrades($year),
            ...$this->missingAttendances($year),
            ...$this->missingDeliberations($year),
            ...$this->unvalidatedClasses($year),
        ];

        return [
            'complete' => $anomalies === [],
            'anomalies' => $anomalies,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function missingGrades(CatechesisYear $year): array
    {
        $anomalies = [];

        $evaluations = Evaluation::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EvaluationStatus::Planned)
            ->with(['classes', 'levels'])
            ->orderBy('id')
            ->get();

        foreach ($evaluations as $evaluation) {
            $classIds = collect($this->evaluationService->concernedClasses($evaluation))->pluck('id');

            $enrollments = Enrollment::query()
                ->where('catechesis_year_id', $year->id)
                ->where('status', EnrollmentStatus::Active)
                ->whereIn('catechesis_class_id', $classIds)
                ->with('catechumen')
                ->orderBy('id')
                ->get();

            $gradedIds = Grade::query()
                ->where('evaluation_id', $evaluation->id)
                ->whereIn('enrollment_id', $enrollments->pluck('id'))
                ->pluck('enrollment_id');

            foreach ($enrollments as $enrollment) {
                if ($gradedIds->contains($enrollment->id)) {
                    continue;
                }

                $anomalies[] = [
                    'type' => 'missing_grade',
                    'message' => 'Une évaluation planifiée n\'a pas toutes ses notes.',
                    'evaluation_id' => $evaluation->id,
                    'evaluation_title' => $evaluation->title,
                    'enrollment_id' => $enrollment->id,
                    'catechumen_id' => $enrollment->catechumen_id,
                    'catechesis_class_id' => $enrollment->catechesis_class_id,
                    'correction' => [
                        'method' => 'POST',
                        'path' => '/api/grades',
                        'evaluation_id' => $evaluation->id,
                        'enrollment_id' => $enrollment->id,
                    ],
                ];
            }
        }

        return $anomalies;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function missingAttendances(CatechesisYear $year): array
    {
        $anomalies = [];

        $sessions = CatechesisSession::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', '!=', SessionStatus::Cancelled)
            ->with('attendances')
            ->orderBy('id')
            ->get();

        foreach ($sessions as $session) {
            $enrollments = Enrollment::query()
                ->where('catechesis_class_id', $session->catechesis_class_id)
                ->where('status', EnrollmentStatus::Active)
                ->orderBy('id')
                ->get();

            $recorded = $session->attendances->pluck('enrollment_id');

            foreach ($enrollments as $enrollment) {
                if ($recorded->contains($enrollment->id)) {
                    continue;
                }

                $anomalies[] = [
                    'type' => 'missing_attendance',
                    'message' => 'Une séance planifiée n\'a pas de présences saisies.',
                    'catechesis_session_id' => $session->id,
                    'enrollment_id' => $enrollment->id,
                    'catechesis_class_id' => $session->catechesis_class_id,
                    'held_on' => $session->held_on?->toDateString(),
                    'correction' => [
                        'method' => 'POST',
                        'path' => '/api/attendances',
                        'catechesis_session_id' => $session->id,
                        'enrollment_id' => $enrollment->id,
                    ],
                ];
            }
        }

        return $anomalies;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function missingDeliberations(CatechesisYear $year): array
    {
        $anomalies = [];

        $enrollments = Enrollment::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EnrollmentStatus::Active)
            ->with(['deliberation', 'catechumen'])
            ->orderBy('id')
            ->get();

        foreach ($enrollments as $enrollment) {
            if ($enrollment->deliberation?->decision_comite !== null) {
                continue;
            }

            $anomalies[] = [
                'type' => 'missing_deliberation',
                'message' => 'Un catéchumène inscrit n\'a pas de décision de délibération.',
                'enrollment_id' => $enrollment->id,
                'catechumen_id' => $enrollment->catechumen_id,
                'catechesis_class_id' => $enrollment->catechesis_class_id,
                'correction' => [
                    'method' => 'PUT',
                    'path' => '/api/deliberations/'.$enrollment->id,
                    'enrollment_id' => $enrollment->id,
                ],
            ];
        }

        return $anomalies;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function unvalidatedClasses(CatechesisYear $year): array
    {
        $anomalies = [];

        $classes = CatechesisClass::query()
            ->where('catechesis_year_id', $year->id)
            ->with('validation')
            ->orderBy('id')
            ->get();

        foreach ($classes as $class) {
            if ($class->validation !== null) {
                continue;
            }

            $anomalies[] = [
                'type' => 'class_not_validated',
                'message' => 'Une classe n\'a pas été validée par le curé.',
                'catechesis_class_id' => $class->id,
                'class_name' => $class->name,
                'site_id' => $class->site_id,
                'correction' => [
                    'method' => 'POST',
                    'path' => '/api/deliberations/validate-class',
                    'catechesis_class_id' => $class->id,
                ],
            ];
        }

        return $anomalies;
    }
}
