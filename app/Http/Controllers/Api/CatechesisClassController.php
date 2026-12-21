<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCatechesisClassRequest;
use App\Http\Requests\UpdateCatechesisClassRequest;
use App\Http\Resources\CatechesisClassResource;
use App\Models\CatechesisClass;
use App\Services\AccessScope;
use App\Services\AuditLogger;
use App\Services\PromotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Classes
 *
 * Classes de catéchèse rattachées à une année, un site et un niveau.
 *
 * @authenticated
 */
class CatechesisClassController extends Controller
{
    /**
     * Lister les classes
     *
     * @queryParam catechesis_year_id int Filtrer par année de catéchèse. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "1ère année A",
     *       "catechesis_year_id": 1,
     *       "site_id": 1,
     *       "level_id": 1,
     *       "year": {"id": 1, "name": "2026-2027", "starts_on": "2026-09-01", "ends_on": "2027-06-30", "status": "ouverte"},
     *       "site": {"id": 1, "name": "Paroisse", "type": "paroisse", "address": null, "is_active": true},
     *       "level": {"id": 1, "number": 1, "name": "Niveau 1"}
     *     }
     *   ]
     * }
     */
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CatechesisClass::class);

        $classes = $accessScope->constrainClasses(CatechesisClass::query(), $request->user())
            ->with(['year', 'site', 'level'])
            ->when($request->integer('catechesis_year_id'), fn ($query, $yearId) => $query->where('catechesis_year_id', $yearId))
            ->when($request->integer('site_id'), fn ($query, $siteId) => $query->where('site_id', $siteId))
            ->orderBy('name')
            ->get();

        return CatechesisClassResource::collection($classes);
    }

    /**
     * Créer une classe
     *
     * @response 201 {
     *   "data": {
     *     "id": 1,
     *     "name": "1ère année A",
     *     "catechesis_year_id": 1,
     *     "site_id": 1,
     *     "level_id": 1
     *   }
     * }
     */
    public function store(StoreCatechesisClassRequest $request, AuditLogger $auditLogger, PromotionService $promotionService): JsonResponse
    {
        $class = CatechesisClass::query()->create($request->validated());

        $auditLogger->log('class.created', $request->user(), $class);

        $promotionService->applyPendingForClass($request->user(), $class);

        return (new CatechesisClassResource($class->load(['year', 'site', 'level'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Afficher une classe
     *
     * @urlParam class int required Identifiant de la classe. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "1ère année A",
     *     "catechesis_year_id": 1,
     *     "site_id": 1,
     *     "level_id": 1
     *   }
     * }
     */
    public function show(CatechesisClass $class): CatechesisClassResource
    {
        $this->authorize('view', $class);

        return new CatechesisClassResource($class->load(['year', 'site', 'level']));
    }

    /**
     * Mettre à jour une classe
     *
     * @urlParam class int required Identifiant de la classe. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "1ère année B",
     *     "catechesis_year_id": 1,
     *     "site_id": 1,
     *     "level_id": 1
     *   }
     * }
     */
    public function update(UpdateCatechesisClassRequest $request, CatechesisClass $class, AuditLogger $auditLogger): CatechesisClassResource
    {
        $class->update($request->validated());

        $auditLogger->log('class.updated', $request->user(), $class);

        return new CatechesisClassResource($class->fresh(['year', 'site', 'level']));
    }

    /**
     * Supprimer une classe
     *
     * @urlParam class int required Identifiant de la classe. Example: 1
     *
     * @response 200 {
     *   "message": "Classe supprimée."
     * }
     */
    public function destroy(Request $request, CatechesisClass $class, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('delete', $class);

        $auditLogger->log('class.deleted', $request->user(), $class);

        $class->delete();

        return response()->json(['message' => 'Classe supprimée.']);
    }
}
