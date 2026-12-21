<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFilterRequest;
use App\Policies\DashboardPolicy;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

/**
 * @group Tableaux de bord
 *
 * Indicateurs de pilotage selon le rôle : curé, responsable local, catéchiste et directeur paroissial.
 *
 * @authenticated
 */
class DashboardController extends Controller
{
    /**
     * Tableau de bord du rôle connecté
     *
     * @queryParam catechesis_year_id int Année de catéchèse. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     */
    public function me(ReportFilterRequest $request, DashboardService $dashboardService, DashboardPolicy $dashboardPolicy): JsonResponse
    {
        abort_unless($dashboardPolicy->viewAny($request->user()), 403);

        return response()->json([
            'data' => $dashboardService->forUser($request->user(), $request->filters()),
        ]);
    }

    /**
     * Tableau de bord du curé
     *
     * Présences par site et par classe, assiduité, répartition des résultats, saisies manquantes et avancement de la clôture.
     *
     * @queryParam catechesis_year_id int Année de catéchèse. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     */
    public function cure(ReportFilterRequest $request, DashboardService $dashboardService, DashboardPolicy $dashboardPolicy): JsonResponse
    {
        abort_unless($dashboardPolicy->viewCure($request->user()), 403);

        return response()->json([
            'data' => $dashboardService->cure($request->user(), $request->filters()),
        ]);
    }

    /**
     * Tableau de bord du responsable local
     *
     * Mêmes indicateurs que le curé, strictement limités au site ou à la station du responsable.
     *
     * @queryParam catechesis_year_id int Année de catéchèse. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     */
    public function responsableLocal(ReportFilterRequest $request, DashboardService $dashboardService, DashboardPolicy $dashboardPolicy): JsonResponse
    {
        abort_unless($dashboardPolicy->viewResponsableLocal($request->user()), 403);

        return response()->json([
            'data' => $dashboardService->responsableLocal($request->user(), $request->filters()),
        ]);
    }

    /**
     * Tableau de bord du catéchiste
     *
     * Classes affectées, séances à saisir, évaluations à noter et alertes d'absentéisme.
     *
     * @queryParam catechesis_year_id int Année de catéchèse. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     */
    public function catechiste(ReportFilterRequest $request, DashboardService $dashboardService, DashboardPolicy $dashboardPolicy): JsonResponse
    {
        abort_unless($dashboardPolicy->viewCatechiste($request->user()), 403);

        return response()->json([
            'data' => $dashboardService->catechiste($request->user(), $request->filters()),
        ]);
    }

    /**
     * Tableau de bord du directeur paroissial
     *
     * Calendrier des évaluations, avancement de la saisie des notes et état des délibérations.
     *
     * @queryParam catechesis_year_id int Année de catéchèse. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     * @queryParam level_id int Filtrer par niveau. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     */
    public function directeur(ReportFilterRequest $request, DashboardService $dashboardService, DashboardPolicy $dashboardPolicy): JsonResponse
    {
        abort_unless($dashboardPolicy->viewDirecteur($request->user()), 403);

        return response()->json([
            'data' => $dashboardService->directeur($request->user(), $request->filters()),
        ]);
    }
}
