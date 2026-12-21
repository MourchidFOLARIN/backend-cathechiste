<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMassRequest;
use App\Http\Requests\UpdateMassRequest;
use App\Http\Resources\MassResource;
use App\Models\Mass;
use App\Services\AccessScope;
use App\Services\MassService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Messes
 *
 * Planification des messes dont la présence est suivie, par paroisse ou station.
 *
 * @authenticated
 */
class MassController extends Controller
{
    /**
     * Lister les messes
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam site_id int Filtrer par site. Example: 1
     */
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Mass::class);

        $masses = $accessScope->constrainMasses(Mass::query(), $request->user())
            ->with(['site', 'year'])
            ->when($request->integer('catechesis_year_id'), fn ($query, $yearId) => $query->where('catechesis_year_id', $yearId))
            ->when($request->integer('site_id'), fn ($query, $siteId) => $query->where('site_id', $siteId))
            ->orderByDesc('held_on')
            ->orderByDesc('id')
            ->paginate(50);

        return MassResource::collection($masses);
    }

    /**
     * Créer une messe
     *
     * @response 201 {"data": {"id": 1, "site_id": 1, "held_on": "2026-10-05", "label": "Messe du dimanche"}}
     */
    public function store(StoreMassRequest $request, MassService $massService): JsonResponse
    {
        $result = $massService->upsert($request->user(), $request->validated(), $request->validated('reason'));

        return (new MassResource($result['mass']))
            ->response()
            ->setStatusCode($result['created'] ? 201 : 200);
    }

    /**
     * Afficher une messe
     *
     * @urlParam mass int required Identifiant de la messe. Example: 1
     */
    public function show(Mass $mass): MassResource
    {
        $this->authorize('view', $mass);

        return new MassResource($mass->load(['site', 'year']));
    }

    /**
     * Mettre à jour une messe
     *
     * @urlParam mass int required Identifiant de la messe. Example: 1
     */
    public function update(UpdateMassRequest $request, Mass $mass, MassService $massService): MassResource
    {
        return new MassResource(
            $massService->update($request->user(), $mass, $request->validated(), $request->validated('reason'))
        );
    }

    /**
     * Supprimer une messe
     *
     * @urlParam mass int required Identifiant de la messe. Example: 1
     *
     * @response 200 {"message": "Messe supprimée."}
     */
    public function destroy(Request $request, Mass $mass, MassService $massService): JsonResponse
    {
        $this->authorize('delete', $mass);

        $massService->delete($request->user(), $mass, $request->string('reason')->toString() ?: null);

        return response()->json(['message' => 'Messe supprimée.']);
    }
}
