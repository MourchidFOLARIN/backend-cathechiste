<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Models\CatechesisYear;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Policies\ReportPolicy;
use App\Services\ReportCardService;
use App\Services\ReportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * @group Rapports
 *
 * Bulletins individuels, exports Excel et PDF des listes et statistiques, dans le périmètre du rôle connecté.
 *
 * @authenticated
 */
class ReportController extends Controller
{
    /**
     * Bulletin d'une inscription
     *
     * Bulletin détaillé (moyenne, notes, présences, décision). Pour une année clôturée, seules les données figées sont lues (F-CONS-1, F-CONS-3).
     *
     * @urlParam enrollment int required Identifiant de l'inscription. Example: 1
     *
     * @response 200 {"data": {"enrollment_id": 1, "weighted_average": 14, "attendance_rate": 100, "decision_finale": "admis", "from_snapshot": true}}
     */
    public function bulletin(Enrollment $enrollment, ReportCardService $reportCardService, ReportPolicy $reportPolicy): JsonResponse
    {
        abort_unless($reportPolicy->viewBulletin(request()->user(), $enrollment), 403);

        return response()->json([
            'data' => $reportCardService->forEnrollment(request()->user(), $enrollment),
        ]);
    }

    /**
     * Bulletin PDF d'une inscription
     *
     * @urlParam enrollment int required Identifiant de l'inscription. Example: 1
     *
     * @response 200 scenario="PDF" <<binary>>
     */
    public function bulletinPdf(Enrollment $enrollment, ReportCardService $reportCardService, ReportPolicy $reportPolicy): Response
    {
        abort_unless($reportPolicy->viewBulletin(request()->user(), $enrollment), 403);

        $bulletin = $reportCardService->forEnrollment(request()->user(), $enrollment);

        return response($reportCardService->pdf($bulletin), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="bulletin-'.$enrollment->id.'.pdf"',
        ]);
    }

    /**
     * Bulletin d'un catéchumène pour une année
     *
     * @urlParam catechumen int required Identifiant du catéchumène. Example: 1
     * @urlParam year int required Identifiant de l'année. Example: 1
     */
    public function catechumenYearBulletin(
        Catechumen $catechumen,
        CatechesisYear $year,
        ReportCardService $reportCardService,
        ReportPolicy $reportPolicy,
    ): JsonResponse {
        abort_unless($reportPolicy->viewHistory(request()->user(), $catechumen), 403);

        $enrollment = Enrollment::query()
            ->where('catechumen_id', $catechumen->id)
            ->where('catechesis_year_id', $year->id)
            ->orderByDesc('id')
            ->firstOrFail();

        abort_unless($reportPolicy->viewBulletin(request()->user(), $enrollment), 403);

        return response()->json([
            'data' => $reportCardService->forEnrollment(request()->user(), $enrollment),
        ]);
    }

    /**
     * Bulletin PDF d'un catéchumène pour une année
     *
     * @urlParam catechumen int required Identifiant du catéchumène. Example: 1
     * @urlParam year int required Identifiant de l'année. Example: 1
     *
     * @response 200 scenario="PDF" <<binary>>
     */
    public function catechumenYearBulletinPdf(
        Catechumen $catechumen,
        CatechesisYear $year,
        ReportCardService $reportCardService,
        ReportPolicy $reportPolicy,
    ): Response {
        abort_unless($reportPolicy->viewHistory(request()->user(), $catechumen), 403);

        $enrollment = Enrollment::query()
            ->where('catechumen_id', $catechumen->id)
            ->where('catechesis_year_id', $year->id)
            ->orderByDesc('id')
            ->firstOrFail();

        abort_unless($reportPolicy->viewBulletin(request()->user(), $enrollment), 403);

        $bulletin = $reportCardService->forEnrollment(request()->user(), $enrollment);

        return response($reportCardService->pdf($bulletin), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="bulletin-'.$catechumen->id.'-'.$year->id.'.pdf"',
        ]);
    }

    /**
     * Export Excel des inscriptions
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     *
     * @response 200 scenario="Excel" <<binary>>
     */
    public function enrollmentsXlsx(ReportFilterRequest $request, ReportExportService $reportExportService, ReportPolicy $reportPolicy): Response
    {
        abort_unless($reportPolicy->viewAny($request->user()), 403);

        return $this->xlsx($reportExportService->xlsx($reportExportService->enrollments($request->user(), $request->filters())), 'inscriptions.xlsx');
    }

    /**
     * Export PDF des inscriptions
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     *
     * @response 200 scenario="PDF" <<binary>>
     */
    public function enrollmentsPdf(ReportFilterRequest $request, ReportExportService $reportExportService, ReportPolicy $reportPolicy): Response
    {
        abort_unless($reportPolicy->viewAny($request->user()), 403);

        return $this->pdf($reportExportService->pdf($reportExportService->enrollments($request->user(), $request->filters())), 'inscriptions.pdf');
    }

    /**
     * Export Excel des présences
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     *
     * @response 200 scenario="Excel" <<binary>>
     */
    public function attendancesXlsx(ReportFilterRequest $request, ReportExportService $reportExportService, ReportPolicy $reportPolicy): Response
    {
        abort_unless($reportPolicy->viewAny($request->user()), 403);

        return $this->xlsx($reportExportService->xlsx($reportExportService->attendances($request->user(), $request->filters())), 'presences.xlsx');
    }

    /**
     * Export PDF des présences
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     *
     * @response 200 scenario="PDF" <<binary>>
     */
    public function attendancesPdf(ReportFilterRequest $request, ReportExportService $reportExportService, ReportPolicy $reportPolicy): Response
    {
        abort_unless($reportPolicy->viewAny($request->user()), 403);

        return $this->pdf($reportExportService->pdf($reportExportService->attendances($request->user(), $request->filters())), 'presences.pdf');
    }

    /**
     * Export Excel des résultats
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     *
     * @response 200 scenario="Excel" <<binary>>
     */
    public function resultsXlsx(ReportFilterRequest $request, ReportExportService $reportExportService, ReportPolicy $reportPolicy): Response
    {
        abort_unless($reportPolicy->viewAny($request->user()), 403);

        return $this->xlsx($reportExportService->xlsx($reportExportService->results($request->user(), $request->filters())), 'resultats.xlsx');
    }

    /**
     * Export PDF des résultats
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     *
     * @response 200 scenario="PDF" <<binary>>
     */
    public function resultsPdf(ReportFilterRequest $request, ReportExportService $reportExportService, ReportPolicy $reportPolicy): Response
    {
        abort_unless($reportPolicy->viewAny($request->user()), 403);

        return $this->pdf($reportExportService->pdf($reportExportService->results($request->user(), $request->filters())), 'resultats.pdf');
    }

    /**
     * Export Excel du tableau de bord
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     *
     * @response 200 scenario="Excel" <<binary>>
     */
    public function dashboardXlsx(ReportFilterRequest $request, ReportExportService $reportExportService, ReportPolicy $reportPolicy): Response
    {
        abort_unless($reportPolicy->viewAny($request->user()), 403);

        return $this->xlsx($reportExportService->xlsx($reportExportService->dashboard($request->user(), $request->filters())), 'tableau-de-bord.xlsx');
    }

    /**
     * Export PDF du tableau de bord
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     *
     * @response 200 scenario="PDF" <<binary>>
     */
    public function dashboardPdf(ReportFilterRequest $request, ReportExportService $reportExportService, ReportPolicy $reportPolicy): Response
    {
        abort_unless($reportPolicy->viewAny($request->user()), 403);

        return $this->pdf($reportExportService->pdf($reportExportService->dashboard($request->user(), $request->filters())), 'tableau-de-bord.pdf');
    }

    private function xlsx(string $contents, string $filename): Response
    {
        return response($contents, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function pdf(string $contents, string $filename): Response
    {
        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
