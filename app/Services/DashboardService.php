<?php

namespace App\Services;

use App\Enums\CatechesisYearStatus;
use App\Enums\Decision;
use App\Enums\EnrollmentStatus;
use App\Enums\EvaluationStatus;
use App\Enums\SessionStatus;
use App\Models\CatechesisClass;
use App\Models\CatechesisSession;
use App\Models\CatechesisYear;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private AccessScope $accessScope,
        private AttendanceIndicatorService $attendanceIndicatorService,
        private ClosureCompletenessService $completenessService,
        private EvaluationService $evaluationService,
        private ResultService $resultService,
    ) {}

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    public function forUser(User $user, array $filters = []): array
    {
        if ($user->isCurePrincipal()) {
            return $this->cure($user, $filters);
        }

        if ($user->isResponsableLocal()) {
            return $this->responsableLocal($user, $filters);
        }

        if ($user->isCatechiste()) {
            return $this->catechiste($user, $filters);
        }

        if ($user->isDirecteurParoissial()) {
            return $this->directeur($user, $filters);
        }

        abort(403);
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    public function cure(User $user, array $filters = []): array
    {
        abort_unless($user->isCurePrincipal(), 403);

        return $this->parishOverview($user, $filters, 'cure');
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    public function responsableLocal(User $user, array $filters = []): array
    {
        abort_unless($user->isResponsableLocal(), 403);
        $this->assertFiltersInScope($user, $filters);

        return $this->parishOverview($user, $filters, 'responsable_local');
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    public function catechiste(User $user, array $filters = []): array
    {
        abort_unless($user->isCatechiste(), 403);
        $this->assertFiltersInScope($user, $filters);

        $year = $this->resolveYear($filters['catechesis_year_id'] ?? null);
        $classes = $this->classes($user, $year, $filters);
        $classIds = $classes->pluck('id')->all();
        $enrollments = $this->enrollments($user, $year, $filters);

        return [
            'role' => 'catechiste',
            'year' => $this->yearPayload($year),
            'classes' => $classes->map(fn (CatechesisClass $class) => [
                'id' => $class->id,
                'name' => $class->name,
                'site_id' => $class->site_id,
                'site_name' => $class->site?->name,
                'level_name' => $class->level?->name,
                'enrollment_count' => $enrollments->where('catechesis_class_id', $class->id)->count(),
            ])->values()->all(),
            'sessions_to_record' => $this->sessionsToRecord($year, $classIds),
            'evaluations_to_grade' => $this->evaluationsToGrade($year, $classIds, $enrollments),
            'absenteeism_alerts' => $this->attendanceIndicatorService->alerts(
                $user,
                $year->id,
                $filters['catechesis_class_id'] ?? null,
            )['data'],
        ];
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    public function directeur(User $user, array $filters = []): array
    {
        abort_unless($user->isDirecteurParoissial(), 403);

        $year = $this->resolveYear($filters['catechesis_year_id'] ?? null);
        $classes = $this->classes($user, $year, $filters);
        $enrollments = $this->enrollments($user, $year, $filters);
        $evaluations = Evaluation::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EvaluationStatus::Planned)
            ->with(['classes', 'levels'])
            ->orderBy('held_on')
            ->orderBy('id')
            ->get();

        $calendar = $evaluations->map(function (Evaluation $evaluation) use ($enrollments) {
            $classIds = collect($this->evaluationService->concernedClasses($evaluation))->pluck('id');
            $expected = $enrollments->whereIn('catechesis_class_id', $classIds);
            $graded = Grade::query()
                ->where('evaluation_id', $evaluation->id)
                ->whereIn('enrollment_id', $expected->pluck('id'))
                ->count();

            return [
                'id' => $evaluation->id,
                'title' => $evaluation->title,
                'held_on' => $evaluation->held_on?->toDateString(),
                'coefficient' => (float) $evaluation->coefficient,
                'expected_grades' => $expected->count(),
                'recorded_grades' => $graded,
                'complete' => $expected->count() > 0 && $graded === $expected->count(),
            ];
        })->values()->all();

        $deliberations = $classes->map(function (CatechesisClass $class) use ($enrollments) {
            $classEnrollments = $enrollments->where('catechesis_class_id', $class->id);
            $decided = $classEnrollments->filter(fn (Enrollment $enrollment) => $enrollment->deliberation?->decision_comite !== null)->count();

            return [
                'catechesis_class_id' => $class->id,
                'class_name' => $class->name,
                'site_id' => $class->site_id,
                'site_name' => $class->site?->name,
                'enrollment_count' => $classEnrollments->count(),
                'committee_decisions' => $decided,
                'pending' => $classEnrollments->count() - $decided,
                'validated' => $class->validation !== null,
            ];
        })->values()->all();

        return [
            'role' => 'directeur',
            'year' => $this->yearPayload($year),
            'evaluation_calendar' => $calendar,
            'grade_progress' => [
                'evaluations' => count($calendar),
                'complete' => collect($calendar)->where('complete', true)->count(),
                'incomplete' => collect($calendar)->where('complete', false)->count(),
            ],
            'deliberations' => $deliberations,
        ];
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    private function parishOverview(User $user, array $filters, string $role): array
    {
        $this->assertFiltersInScope($user, $filters);
        $year = $this->resolveYear($filters['catechesis_year_id'] ?? null);
        $classes = $this->classes($user, $year, $filters);
        $enrollments = $this->enrollments($user, $year, $filters);
        $sites = $this->sites($user, $classes);

        foreach ($enrollments as $enrollment) {
            if ($enrollment->result === null && ! $year->isClosed()) {
                $this->resultService->persist($enrollment, official: false);
                $enrollment->load('result');
            }
        }

        $attendanceByClass = $classes->map(function (CatechesisClass $class) use ($enrollments) {
            $classEnrollments = $enrollments->where('catechesis_class_id', $class->id);
            $rates = $classEnrollments
                ->map(fn (Enrollment $enrollment) => $enrollment->result?->attendance_rate)
                ->filter(fn ($rate) => $rate !== null)
                ->map(fn ($rate) => (float) $rate);

            return [
                'catechesis_class_id' => $class->id,
                'class_name' => $class->name,
                'site_id' => $class->site_id,
                'site_name' => $class->site?->name,
                'enrollment_count' => $classEnrollments->count(),
                'attendance_rate' => $rates->isEmpty() ? null : round($rates->avg(), 2),
            ];
        })->values();

        $attendanceBySite = $sites->map(function (Site $site) use ($attendanceByClass, $enrollments) {
            $siteClasses = $attendanceByClass->where('site_id', $site->id);
            $rates = $siteClasses->pluck('attendance_rate')->filter(fn ($rate) => $rate !== null);

            return [
                'site_id' => $site->id,
                'site_name' => $site->name,
                'class_count' => $siteClasses->count(),
                'enrollment_count' => $enrollments->filter(
                    fn (Enrollment $enrollment) => $enrollment->catechesisClass?->site_id === $site->id
                )->count(),
                'attendance_rate' => $rates->isEmpty() ? null : round($rates->avg(), 2),
            ];
        })->values();

        $overallRates = $attendanceByClass->pluck('attendance_rate')->filter(fn ($rate) => $rate !== null);

        $admis = $enrollments->filter(fn (Enrollment $enrollment) => $this->finalDecision($enrollment) === Decision::Admis)->count();
        $refuse = $enrollments->filter(fn (Enrollment $enrollment) => $this->finalDecision($enrollment) === Decision::Refuse)->count();
        $pending = $enrollments->count() - $admis - $refuse;

        $completeness = $this->completenessService->check($year);
        $visibleClassIds = $classes->pluck('id')->all();
        $anomalies = collect($completeness['anomalies'])
            ->filter(function (array $anomaly) use ($visibleClassIds) {
                $classId = $anomaly['catechesis_class_id'] ?? null;

                return $classId === null || in_array((int) $classId, $visibleClassIds, true);
            })
            ->values()
            ->all();

        return [
            'role' => $role,
            'year' => $this->yearPayload($year),
            'attendance' => [
                'overall_rate' => $overallRates->isEmpty() ? null : round($overallRates->avg(), 2),
                'by_site' => $attendanceBySite->all(),
                'by_class' => $attendanceByClass->all(),
            ],
            'results' => [
                'admis' => $admis,
                'refuse' => $refuse,
                'en_attente' => $pending,
                'total' => $enrollments->count(),
            ],
            'missing_entries' => [
                'sessions_without_attendance' => collect($anomalies)->where('type', 'missing_attendance')->values()->all(),
                'incomplete_evaluations' => collect($anomalies)->where('type', 'missing_grade')->values()->all(),
                'anomalies' => $anomalies,
            ],
            'closure' => [
                'status' => $year->status->value,
                'complete' => $anomalies === [],
                'classes_validated' => $classes->filter(fn (CatechesisClass $class) => $class->validation !== null)->count(),
                'classes_total' => $classes->count(),
                'parish_validated' => $year->parish_validated_at !== null,
                'closed_at' => $year->closed_at,
            ],
        ];
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     */
    public function assertFiltersInScope(User $user, array $filters): void
    {
        if (! empty($filters['site_id'])) {
            $site = Site::query()->findOrFail((int) $filters['site_id']);
            abort_unless($this->accessScope->canViewSite($user, $site), 403);
        }

        if (! empty($filters['catechesis_class_id'])) {
            $class = CatechesisClass::query()->findOrFail((int) $filters['catechesis_class_id']);
            abort_unless($this->accessScope->canViewClass($user, $class), 403);
        }
    }

    private function resolveYear(?int $yearId): CatechesisYear
    {
        if ($yearId) {
            return CatechesisYear::query()->findOrFail($yearId);
        }

        return CatechesisYear::query()
            ->whereIn('status', [CatechesisYearStatus::Ouverte, CatechesisYearStatus::EnDeliberation])
            ->orderByDesc('id')
            ->first()
            ?? CatechesisYear::query()->orderByDesc('id')->firstOrFail();
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return Collection<int, CatechesisClass>
     */
    private function classes(User $user, CatechesisYear $year, array $filters): Collection
    {
        return $this->accessScope->constrainClasses(CatechesisClass::query(), $user)
            ->with(['site', 'level', 'validation'])
            ->where('catechesis_year_id', $year->id)
            ->when($filters['site_id'] ?? null, fn ($query, $siteId) => $query->where('site_id', $siteId))
            ->when($filters['level_id'] ?? null, fn ($query, $levelId) => $query->where('level_id', $levelId))
            ->when($filters['catechesis_class_id'] ?? null, fn ($query, $classId) => $query->whereKey($classId))
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return Collection<int, Enrollment>
     */
    private function enrollments(User $user, CatechesisYear $year, array $filters): Collection
    {
        return $this->accessScope->constrainEnrollments(Enrollment::query(), $user)
            ->with(['catechumen', 'catechesisClass.site', 'catechesisClass.level', 'result', 'deliberation', 'year'])
            ->where('catechesis_year_id', $year->id)
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])
            ->when($filters['catechesis_class_id'] ?? null, fn ($query, $classId) => $query->where('catechesis_class_id', $classId))
            ->when($filters['site_id'] ?? null, fn ($query, $siteId) => $query->whereHas(
                'catechesisClass',
                fn ($class) => $class->where('site_id', $siteId),
            ))
            ->when($filters['level_id'] ?? null, fn ($query, $levelId) => $query->whereHas(
                'catechesisClass',
                fn ($class) => $class->where('level_id', $levelId),
            ))
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, CatechesisClass>  $classes
     * @return Collection<int, Site>
     */
    private function sites(User $user, Collection $classes): Collection
    {
        $siteIds = $classes->pluck('site_id')->unique()->values();

        return $this->accessScope->constrainSites(Site::query(), $user)
            ->whereIn('id', $siteIds)
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  list<int>  $classIds
     * @return list<array<string, mixed>>
     */
    private function sessionsToRecord(CatechesisYear $year, array $classIds): array
    {
        $sessions = CatechesisSession::query()
            ->where('catechesis_year_id', $year->id)
            ->whereIn('catechesis_class_id', $classIds)
            ->where('status', '!=', SessionStatus::Cancelled)
            ->with('attendances')
            ->orderBy('held_on')
            ->orderBy('id')
            ->get();

        $rows = [];

        foreach ($sessions as $session) {
            $expected = Enrollment::query()
                ->where('catechesis_class_id', $session->catechesis_class_id)
                ->where('status', EnrollmentStatus::Active)
                ->count();
            $recorded = $session->attendances->count();

            if ($expected > 0 && $recorded < $expected) {
                $rows[] = [
                    'catechesis_session_id' => $session->id,
                    'catechesis_class_id' => $session->catechesis_class_id,
                    'held_on' => $session->held_on?->toDateString(),
                    'theme' => $session->theme,
                    'expected' => $expected,
                    'recorded' => $recorded,
                ];
            }
        }

        return $rows;
    }

    /**
     * @param  list<int>  $classIds
     * @param  Collection<int, Enrollment>  $enrollments
     * @return list<array<string, mixed>>
     */
    private function evaluationsToGrade(CatechesisYear $year, array $classIds, Collection $enrollments): array
    {
        $evaluations = Evaluation::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EvaluationStatus::Planned)
            ->with(['classes', 'levels'])
            ->orderBy('held_on')
            ->get();

        $rows = [];

        foreach ($evaluations as $evaluation) {
            $concerned = collect($this->evaluationService->concernedClasses($evaluation))
                ->pluck('id')
                ->intersect($classIds);

            if ($concerned->isEmpty()) {
                continue;
            }

            $expected = $enrollments->whereIn('catechesis_class_id', $concerned->all());
            $graded = Grade::query()
                ->where('evaluation_id', $evaluation->id)
                ->whereIn('enrollment_id', $expected->pluck('id'))
                ->count();

            if ($expected->count() > 0 && $graded < $expected->count()) {
                $rows[] = [
                    'evaluation_id' => $evaluation->id,
                    'title' => $evaluation->title,
                    'held_on' => $evaluation->held_on?->toDateString(),
                    'expected' => $expected->count(),
                    'recorded' => $graded,
                ];
            }
        }

        return $rows;
    }

    private function finalDecision(Enrollment $enrollment): ?Decision
    {
        return $enrollment->deliberation?->decision_finale
            ?? $enrollment->deliberation?->decision_comite
            ?? $enrollment->result?->decision_automatique;
    }

    /**
     * @return array{id: int, name: string, status: string}
     */
    private function yearPayload(CatechesisYear $year): array
    {
        return [
            'id' => $year->id,
            'name' => $year->name,
            'status' => $year->status->value,
        ];
    }
}
