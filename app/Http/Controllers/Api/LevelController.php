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

class LevelController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Level::class);

        return LevelResource::collection(Level::query()->orderBy('number')->get());
    }

    public function store(StoreLevelRequest $request, AuditLogger $auditLogger): JsonResponse
    {
        $level = Level::query()->create($request->validated());

        $auditLogger->log('level.created', $request->user(), $level);

        return (new LevelResource($level))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Level $level): LevelResource
    {
        $this->authorize('view', $level);

        return new LevelResource($level);
    }

    public function update(UpdateLevelRequest $request, Level $level, AuditLogger $auditLogger): LevelResource
    {
        $level->update($request->validated());

        $auditLogger->log('level.updated', $request->user(), $level);

        return new LevelResource($level->fresh());
    }

    public function destroy(Level $level): JsonResponse
    {
        $this->authorize('delete', $level);

        return response()->json(['message' => 'Les niveaux 1 à 5 ne peuvent pas être supprimés.'], 405);
    }
}
