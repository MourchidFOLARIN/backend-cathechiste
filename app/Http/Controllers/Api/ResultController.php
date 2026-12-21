<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecalculateResultsRequest;
use App\Http\Resources\EnrollmentResultResource;
use App\Models\Enrollment;
use App\Models\EnrollmentResult;
use App\Services\ResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Résultats
 *
 * Calcul de la moyenne pondérée, du taux d'assiduité et de la décision automatique selon les seuils figés de l'année.
 *
 * @authenticated
 */
class ResultController extends Controller
{
    /**
     * Lister les résultats
     *
     * Consultation par année, classe, site, niveau ou inscription. Pendant l'année, le calcul est une simulation ; le résultat officiel est celui produit à l'ouverture de la délibération.
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam enrollment_id int Filtrer par inscription. Example: 1
     * @queryParam simulation boolean Forcer un recalcul de simulation. Example: false
     *
     * @response 200 {"data": [{"enrollment_id": 1, "weighted_average": 14.67, "attendance_rate": 77.5, "decision_automatique": "admis", "is_official": false}]}
     */
    public function index(Request $request, ResultService $resultService): JsonResponse
    {
        $this->authorize('viewAny', EnrollmentResult::class);

        $results = $resultService->list(
            $request->user(),
            $request->integer('catechesis_year_id') ?: null,
            $request->integer('catechesis_class_id') ?: null,
            $request->integer('site_id') ?: null,
            $request->integer('level_id') ?: null,
            $request->integer('enrollment_id') ?: null,
            $request->boolean('simulation'),
        );

        return EnrollmentResultResource::collection($results)->response()->setStatusCode(200);
    }

    /**
     * Afficher le résultat d'une inscription
     *
     * @urlParam enrollment int required Identifiant de l'inscription. Example: 1
     *
     * @queryParam simulation boolean Forcer un recalcul de simulation. Example: true
     */
    public function show(Request $request, Enrollment $enrollment, ResultService $resultService): JsonResponse
    {
        $this->authorize('viewEnrollment', [EnrollmentResult::class, $enrollment]);

        return (new EnrollmentResultResource(
            $resultService->show($request->user(), $enrollment, $request->boolean('simulation'))
        ))->response()->setStatusCode(200);
    }

    /**
     * Recalculer les résultats
     *
     * Recalcule la moyenne, le taux de présence et la décision automatique. Impossible après clôture (RG-03).
     *
     * @response 200 {"data": [{"enrollment_id": 1, "weighted_average": 12.5, "attendance_rate": 80, "decision_automatique": "admis"}]}
     */
    public function recalculate(RecalculateResultsRequest $request, ResultService $resultService): JsonResponse
    {
        $results = $resultService->recalculate(
            $request->user(),
            $request->integer('catechesis_year_id') ?: null,
            $request->integer('catechesis_class_id') ?: null,
            $request->integer('site_id') ?: null,
            $request->integer('level_id') ?: null,
            $request->integer('enrollment_id') ?: null,
            $request->boolean('official'),
            $request->validated('reason'),
        );

        return EnrollmentResultResource::collection($results)->response();
    }
}
