<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLevelRequest;
use App\Http\Requests\UpdateLevelRequest;
use App\Http\Resources\LevelResource;
use App\Models\Level;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Niveaux
 *
 * Niveaux de catéchèse (1 à 5). Les niveaux existants ne peuvent pas être supprimés.
 *
 * @authenticated
 */
class LevelController extends Controller
{
    /**
     * Lister les niveaux
     *
     * @response 200 {
     *   "data": [
     *     {"id": 1, "number": 1, "name": "Niveau 1"},
     *     {"id": 2, "number": 2, "name": "Niveau 2"}
     *   ]
     * }
     */
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Level::class);

        return LevelResource::collection(Level::query()->orderBy('number')->get());
    }

    /**
     * Créer un niveau
     *
     * @response 201 {
     *   "data": {"id": 1, "number": 1, "name": "Première année"}
     * }
     */
    public function store(StoreLevelRequest $request, AuditLogger $auditLogger): JsonResponse
    {
        $level = Level::query()->create($request->validated());

        $auditLogger->log('level.created', $request->user(), $level);

        return (new LevelResource($level))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Afficher un niveau
     *
     * @urlParam level int required Identifiant du niveau. Example: 1
     *
     * @response 200 {
     *   "data": {"id": 1, "number": 1, "name": "Niveau 1"}
     * }
     */
    public function show(Level $level): LevelResource
    {
        $this->authorize('view', $level);

        return new LevelResource($level);
    }

    /**
     * Mettre à jour un niveau
     *
     * @urlParam level int required Identifiant du niveau. Example: 1
     *
     * @response 200 {
     *   "data": {"id": 1, "number": 1, "name": "Première année"}
     * }
     */
    public function update(UpdateLevelRequest $request, Level $level, AuditLogger $auditLogger): LevelResource
    {
        $level->update($request->validated());

        $auditLogger->log('level.updated', $request->user(), $level);

        return new LevelResource($level->fresh());
    }

    /**
     * Supprimer un niveau
     *
     * Les niveaux 1 à 5 ne peuvent pas être supprimés.
     *
     * @urlParam level int required Identifiant du niveau. Example: 1
     *
     * @response 405 {
     *   "message": "Les niveaux 1 à 5 ne peuvent pas être supprimés."
     * }
     */
    public function destroy(Level $level): JsonResponse
    {
        $this->authorize('delete', $level);

        return response()->json(['message' => 'Les niveaux 1 à 5 ne peuvent pas être supprimés.'], 405);
    }
}
