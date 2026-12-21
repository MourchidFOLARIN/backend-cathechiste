<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class ReportExportService
{
    public function __construct(
        private AccessScope $accessScope,
        private DashboardService $dashboardService,
        private SpreadsheetExporter $spreadsheetExporter,
        private ResultService $resultService,
    ) {}

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array{title: string, headers: list<string>, rows: list<list<string|int|float|null>>, records: list<array<string, mixed>>}
     */
    public function enrollments(User $user, array $filters): array
    {
        $this->assertReadable($user, $filters);
        $enrollments = $this->enrollmentsQuery($user, $filters);

        $records = $enrollments->map(fn (Enrollment $enrollment) => [
            'catechumen' => trim(($enrollment->catechumen?->last_name ?? '').' '.($enrollment->catechumen?->first_names ?? '')),
            'year' => $enrollment->snapshot_year_name ?: $enrollment->year?->name,
            'site' => $enrollment->snapshot_site_name ?: $enrollment->catechesisClass?->site?->name,
            'level' => $enrollment->snapshot_level_name ?: $enrollment->catechesisClass?->level?->name,
            'class' => $enrollment->snapshot_class_name ?: $enrollment->catechesisClass?->name,
            'status' => $enrollment->status?->value,
        ])->values()->all();

        return [
            'title' => 'Liste des inscriptions',
            'headers' => ['Catéchumène', 'Année', 'Site', 'Niveau', 'Classe', 'Statut'],
            'rows' => array_map(fn (array $record) => array_values($record), $records),
            'records' => $records,
        ];
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array{title: string, headers: list<string>, rows: list<list<string|int|float|null>>, records: list<array<string, mixed>>}
     */
    public function attendances(User $user, array $filters): array
    {
        $this->assertReadable($user, $filters);

        $attendances = $this->accessScope->constrainAttendances(Attendance::query(), $user)
            ->with(['enrollment.catechumen', 'enrollment.catechesisClass.site', 'enrollment.catechesisClass.level', 'enrollment.year', 'catechesisSession', 'mass'])
            ->when($filters['catechesis_year_id'] ?? null, fn ($query, $yearId) => $query->whereHas(
                'enrollment',
                fn ($enrollment) => $enrollment->where('catechesis_year_id', $yearId),
            ))
            ->when($filters['catechesis_class_id'] ?? null, fn ($query, $classId) => $query->whereHas(
                'enrollment',
                fn ($enrollment) => $enrollment->where('catechesis_class_id', $classId),
            ))
            ->when($filters['site_id'] ?? null, fn ($query, $siteId) => $query->whereHas(
                'enrollment.catechesisClass',
                fn ($class) => $class->where('site_id', $siteId),
            ))
            ->when($filters['level_id'] ?? null, fn ($query, $levelId) => $query->whereHas(
                'enrollment.catechesisClass',
                fn ($class) => $class->where('level_id', $levelId),
            ))
            ->orderBy('id')
            ->get();

        $records = $attendances->map(function (Attendance $attendance) {
            $enrollment = $attendance->enrollment;

            return [
                'catechumen' => trim(($enrollment?->catechumen?->last_name ?? '').' '.($enrollment?->catechumen?->first_names ?? '')),
                'year' => $enrollment?->snapshot_year_name ?: $enrollment?->year?->name,
                'site' => $enrollment?->snapshot_site_name ?: $enrollment?->catechesisClass?->site?->name,
                'class' => $enrollment?->snapshot_class_name ?: $enrollment?->catechesisClass?->name,
                'event' => $attendance->catechesis_session_id ? 'seance' : 'messe',
                'held_on' => $attendance->catechesisSession?->held_on?->toDateString()
                    ?? $attendance->mass?->held_on?->toDateString(),
                'status' => $attendance->status?->value,
            ];
        })->values()->all();

        return [
            'title' => 'Liste des présences',
            'headers' => ['Catéchumène', 'Année', 'Site', 'Classe', 'Événement', 'Date', 'Statut'],
            'rows' => array_map(fn (array $record) => array_values($record), $records),
            'records' => $records,
        ];
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array{title: string, headers: list<string>, rows: list<list<string|int|float|null>>, records: list<array<string, mixed>>}
     */
    public function results(User $user, array $filters): array
    {
        $this->assertReadable($user, $filters);

        $results = $this->resultService->list(
            $user,
            $filters['catechesis_year_id'] ?? null,
            $filters['catechesis_class_id'] ?? null,
            $filters['site_id'] ?? null,
            $filters['level_id'] ?? null,
        );

        $records = $results->map(function ($result) {
            $enrollment = $result->enrollment;

            return [
                'catechumen' => trim(($enrollment?->catechumen?->last_name ?? '').' '.($enrollment?->catechumen?->first_names ?? '')),
                'year' => $enrollment?->snapshot_year_name ?: $enrollment?->year?->name,
                'site' => $enrollment?->snapshot_site_name ?: $enrollment?->catechesisClass?->site?->name,
                'class' => $enrollment?->snapshot_class_name ?: $enrollment?->catechesisClass?->name,
                'average' => $result->weighted_average,
                'attendance_rate' => $result->attendance_rate,
                'decision_automatique' => $result->decision_automatique?->value,
                'decision_finale' => $enrollment?->deliberation?->decision_finale?->value,
            ];
        })->values()->all();

        return [
            'title' => 'Liste des résultats et délibérations',
            'headers' => ['Catéchumène', 'Année', 'Site', 'Classe', 'Moyenne', 'Assiduité', 'Décision automatique', 'Décision finale'],
            'rows' => array_map(fn (array $record) => array_values($record), $records),
            'records' => $records,
        ];
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return array{title: string, headers: list<string>, rows: list<list<string|int|float|null>>, records: list<array<string, mixed>>}
     */
    public function dashboard(User $user, array $filters): array
    {
        $this->assertReadable($user, $filters);
        $dashboard = $this->dashboardService->forUser($user, $filters);

        $records = [];

        if (isset($dashboard['attendance']['by_class'])) {
            foreach ($dashboard['attendance']['by_class'] as $row) {
                $records[] = [
                    'indicateur' => 'assiduite_classe',
                    'libelle' => $row['class_name'],
                    'site' => $row['site_name'],
                    'valeur' => $row['attendance_rate'],
                ];
            }
        }

        if (isset($dashboard['results'])) {
            foreach (['admis', 'refuse', 'en_attente'] as $key) {
                $records[] = [
                    'indicateur' => 'resultats',
                    'libelle' => $key,
                    'site' => null,
                    'valeur' => $dashboard['results'][$key],
                ];
            }
        }

        if (isset($dashboard['classes'])) {
            foreach ($dashboard['classes'] as $row) {
                $records[] = [
                    'indicateur' => 'classe',
                    'libelle' => $row['name'],
                    'site' => $row['site_name'],
                    'valeur' => $row['enrollment_count'],
                ];
            }
        }

        if (isset($dashboard['evaluation_calendar'])) {
            foreach ($dashboard['evaluation_calendar'] as $row) {
                $records[] = [
                    'indicateur' => 'evaluation',
                    'libelle' => $row['title'],
                    'site' => $row['held_on'],
                    'valeur' => $row['recorded_grades'].'/'.$row['expected_grades'],
                ];
            }
        }

        return [
            'title' => 'Statistiques du tableau de bord',
            'headers' => ['Indicateur', 'Libellé', 'Site / date', 'Valeur'],
            'rows' => array_map(fn (array $record) => array_values($record), $records),
            'records' => $records,
        ];
    }

    /**
     * @param  array{title: string, headers: list<string>, rows: list<list<string|int|float|null>>, records: list<array<string, mixed>>}  $dataset
     */
    public function xlsx(array $dataset): string
    {
        return $this->spreadsheetExporter->xlsx($dataset['headers'], $dataset['rows']);
    }

    /**
     * @param  array{title: string, headers: list<string>, rows: list<list<string|int|float|null>>, records: list<array<string, mixed>>}  $dataset
     */
    public function pdf(array $dataset): string
    {
        return Pdf::loadView('pdf.report-table', [
            'parishName' => config('catechesis.parish_name'),
            'title' => $dataset['title'],
            'headers' => $dataset['headers'],
            'rows' => $dataset['rows'],
        ])->setPaper('a4', 'landscape')->output();
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     */
    private function assertReadable(User $user, array $filters): void
    {
        abort_unless($this->accessScope->canAccessPedagogy($user), 403);
        abort_if($user->isCatechumene(), 403);
        $this->dashboardService->assertFiltersInScope($user, $filters);
    }

    /**
     * @param  array{catechesis_year_id?: int|null, site_id?: int|null, level_id?: int|null, catechesis_class_id?: int|null}  $filters
     * @return Collection<int, Enrollment>
     */
    private function enrollmentsQuery(User $user, array $filters): Collection
    {
        return $this->accessScope->constrainEnrollments(Enrollment::query(), $user)
            ->with(['catechumen', 'catechesisClass.site', 'catechesisClass.level', 'year'])
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed, EnrollmentStatus::Provisional])
            ->when($filters['catechesis_year_id'] ?? null, fn ($query, $yearId) => $query->where('catechesis_year_id', $yearId))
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
}
