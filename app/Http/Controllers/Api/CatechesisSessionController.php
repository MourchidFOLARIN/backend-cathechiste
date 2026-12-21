<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCatechesisSessionRequest;
use App\Http\Requests\UpdateCatechesisSessionRequest;
use App\Http\Resources\CatechesisSessionResource;
use App\Models\CatechesisSession;
use App\Services\AccessScope;
use App\Services\CatechesisSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Séances
 *
 * Planification et suivi des séances de catéchèse par classe, année, date, thème et statut.
 *
 * @authenticated
 */
class CatechesisSessionController extends Controller
{
    /**
     * Lister les séances
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     * @queryParam status string Filtrer par statut. Example: planned
     *
     * @response 200 {"data": [{"id": 1, "catechesis_class_id": 1, "held_on": "2026-10-04", "theme": "Le Credo", "status": "planned"}]}
     */
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CatechesisSession::class);

        $sessions = $accessScope->constrainSessions(CatechesisSession::query(), $request->user())
            ->with(['catechesisClass.site', 'catechesisClass.level', 'year'])
            ->when($request->integer('catechesis_year_id'), fn ($query, $yearId) => $query->where('catechesis_year_id', $yearId))
            ->when($request->integer('catechesis_class_id'), fn ($query, $classId) => $query->where('catechesis_class_id', $classId))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByDesc('held_on')
            ->orderByDesc('id')
            ->paginate(50);

        return CatechesisSessionResource::collection($sessions);
    }

    /**
     * Créer une séance
     *
     * Un `client_uuid` déjà connu est rejoué sans créer de doublon.
     *
     * @response 201 {"data": {"id": 1, "catechesis_class_id": 1, "held_on": "2026-10-04", "theme": "Le Credo", "status": "planned"}}
     */
    public function store(StoreCatechesisSessionRequest $request, CatechesisSessionService $sessionService): JsonResponse
    {
        $result = $sessionService->upsert($request->user(), $request->validated(), $request->validated('reason'));

        return (new CatechesisSessionResource($result['session']))
            ->response()
            ->setStatusCode($result['created'] ? 201 : 200);
    }

    /**
     * Afficher une séance
     *
     * @urlParam catechesis_session int required Identifiant de la séance. Example: 1
     */
    public function show(CatechesisSession $catechesisSession): CatechesisSessionResource
    {
        $this->authorize('view', $catechesisSession);

        return new CatechesisSessionResource(
            $catechesisSession->load(['catechesisClass.site', 'catechesisClass.level', 'year'])
        );
    }

    /**
     * Mettre à jour une séance
     *
     * @urlParam catechesis_session int required Identifiant de la séance. Example: 1
     */
    public function update(
        UpdateCatechesisSessionRequest $request,
        CatechesisSession $catechesisSession,
        CatechesisSessionService $sessionService,
    ): CatechesisSessionResource {
        $session = $sessionService->update(
            $request->user(),
            $catechesisSession,
            $request->validated(),
            $request->validated('reason'),
        );

        return new CatechesisSessionResource($session);
    }

    /**
     * Supprimer une séance
     *
     * @urlParam catechesis_session int required Identifiant de la séance. Example: 1
     *
     * @response 200 {"message": "Séance supprimée."}
     */
    public function destroy(Request $request, CatechesisSession $catechesisSession, CatechesisSessionService $sessionService): JsonResponse
    {
        $this->authorize('delete', $catechesisSession);

        $sessionService->delete($request->user(), $catechesisSession, $request->string('reason')->toString() ?: null);

        return response()->json(['message' => 'Séance supprimée.']);
    }
}
