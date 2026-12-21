<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaunchCatechesisYearRequest;
use App\Http\Requests\StoreCatechesisYearRequest;
use App\Http\Requests\UpdateCatechesisYearRequest;
use App\Http\Requests\UpdateYearLevelSettingsRequest;
use App\Http\Resources\CatechesisYearResource;
use App\Models\CatechesisYear;
use App\Services\AuditLogger;
use App\Services\YearLifecycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Années de catéchèse
 *
 * Cycle de vie d'une année : préparation, paramétrage par niveau, lancement. Une année ne peut pas être supprimée.
 *
 * @authenticated
 */
class CatechesisYearController extends Controller
{
    /**
     * Lister les années
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "2026-2027",
     *       "starts_on": "2026-09-01",
     *       "ends_on": "2027-06-30",
     *       "status": "preparee",
     *       "settings_frozen_at": null,
     *       "opened_at": null,
     *       "opened_by": null,
     *       "level_settings": [
     *         {"id": 1, "level_id": 1, "level": {"id": 1, "number": 1, "name": "Niveau 1"}, "min_average": 10, "min_attendance_rate": 75, "session_weight": 50, "mass_weight": 50, "default_coefficient": 1}
     *       ]
     *     }
     *   ]
     * }
     */
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CatechesisYear::class);

        $years = CatechesisYear::query()
            ->with('levelSettings.level')
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->get();

        return CatechesisYearResource::collection($years);
    }

    /**
     * Créer une année
     *
     * Crée une année en statut préparée. Un motif est obligatoire pour le compte partagé du Directeur.
     *
     * @response 201 {
     *   "data": {
     *     "id": 1,
     *     "name": "2026-2027",
     *     "starts_on": "2026-09-01",
     *     "ends_on": "2027-06-30",
     *     "status": "preparee",
     *     "settings_frozen_at": null,
     *     "opened_at": null,
     *     "opened_by": null
     *   }
     * }
     */
    public function store(StoreCatechesisYearRequest $request, YearLifecycleService $yearLifecycleService): JsonResponse
    {
        $year = $yearLifecycleService->create(
            $request->user(),
            $request->safe()->only(['name', 'starts_on', 'ends_on', 'excused_absence_rule', 'evaluation_absence_rule']),
            $request->validated('settings'),
            $request->validated('reason'),
        );

        return (new CatechesisYearResource($year))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Afficher une année
     *
     * @urlParam year int required Identifiant de l'année de catéchèse. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "2026-2027",
     *     "starts_on": "2026-09-01",
     *     "ends_on": "2027-06-30",
     *     "status": "preparee",
     *     "settings_frozen_at": null,
     *     "opened_at": null,
     *     "opened_by": null,
     *     "level_settings": []
     *   }
     * }
     */
    public function show(CatechesisYear $year): CatechesisYearResource
    {
        $this->authorize('view', $year);

        return new CatechesisYearResource($year->load('levelSettings.level'));
    }

    /**
     * Mettre à jour une année
     *
     * @urlParam year int required Identifiant de l'année de catéchèse. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "2026-2027",
     *     "starts_on": "2026-09-01",
     *     "ends_on": "2027-07-15",
     *     "status": "preparee",
     *     "settings_frozen_at": null,
     *     "opened_at": null,
     *     "opened_by": null,
     *     "level_settings": []
     *   }
     * }
     */
    public function update(UpdateCatechesisYearRequest $request, CatechesisYear $year, AuditLogger $auditLogger): CatechesisYearResource
    {
        $year->update($request->safe()->only(['name', 'starts_on', 'ends_on']));

        $auditLogger->log('year.updated', $request->user(), $year, $request->validated('reason'));

        return new CatechesisYearResource($year->fresh('levelSettings.level'));
    }

    /**
     * Supprimer une année
     *
     * Une année de catéchèse ne peut pas être supprimée.
     *
     * @urlParam year int required Identifiant de l'année de catéchèse. Example: 1
     *
     * @response 405 {
     *   "message": "Une année de catéchèse ne peut pas être supprimée."
     * }
     */
    public function destroy(CatechesisYear $year): JsonResponse
    {
        $this->authorize('delete', $year);

        return response()->json(['message' => 'Une année de catéchèse ne peut pas être supprimée.'], 405);
    }

    /**
     * Paramètres proposés
     *
     * Retourne les paramètres pédagogiques proposés pour chaque niveau de l'année.
     *
     * @urlParam year int required Identifiant de l'année de catéchèse. Example: 1
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "level_id": 1,
     *       "min_average": 10,
     *       "min_attendance_rate": 70,
     *       "session_weight": 60,
     *       "mass_weight": 40,
     *       "default_coefficient": 1
     *     }
     *   ]
     * }
     */
    public function proposedSettings(CatechesisYear $year, YearLifecycleService $yearLifecycleService): JsonResponse
    {
        $this->authorize('view', $year);

        return response()->json([
            'data' => $yearLifecycleService->proposedSettings($year),
        ]);
    }

    /**
     * Mettre à jour les paramètres de niveau
     *
     * Enregistre les seuils et coefficients par niveau tant que l'année est encore préparée.
     *
     * @urlParam year int required Identifiant de l'année de catéchèse. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "2026-2027",
     *     "starts_on": "2026-09-01",
     *     "ends_on": "2027-06-30",
     *     "status": "preparee",
     *     "settings_frozen_at": null,
     *     "opened_at": null,
     *     "opened_by": null,
     *     "level_settings": [
     *       {"id": 1, "level_id": 1, "min_average": 10, "min_attendance_rate": 70, "session_weight": 60, "mass_weight": 40, "default_coefficient": 1}
     *     ]
     *   }
     * }
     */
    public function updateSettings(
        UpdateYearLevelSettingsRequest $request,
        CatechesisYear $year,
        YearLifecycleService $yearLifecycleService,
    ): CatechesisYearResource {
        $year = $yearLifecycleService->updateSettings(
            $request->user(),
            $year,
            $request->validated('settings'),
            $request->validated('reason'),
        );

        return new CatechesisYearResource($year);
    }

    /**
     * Lancer une année
     *
     * Ouvre l'année, fige les paramètres de niveau et autorise les inscriptions.
     *
     * @urlParam year int required Identifiant de l'année de catéchèse. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "2026-2027",
     *     "starts_on": "2026-09-01",
     *     "ends_on": "2027-06-30",
     *     "status": "ouverte",
     *     "settings_frozen_at": "2026-09-01T08:00:00.000000Z",
     *     "opened_at": "2026-09-01T08:00:00.000000Z",
     *     "opened_by": 1,
     *     "level_settings": []
     *   }
     * }
     */
    public function launch(
        LaunchCatechesisYearRequest $request,
        CatechesisYear $year,
        YearLifecycleService $yearLifecycleService,
    ): CatechesisYearResource {
        $year = $yearLifecycleService->launch($request->user(), $year, $request->validated('reason'));

        return new CatechesisYearResource($year);
    }
}
