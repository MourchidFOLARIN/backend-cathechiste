<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCatechesisClassRequest;
use App\Http\Requests\UpdateCatechesisClassRequest;
use App\Http\Resources\CatechesisClassResource;
use App\Models\CatechesisClass;
use App\Services\AccessScope;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatechesisClassController extends Controller
{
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

    public function store(StoreCatechesisClassRequest $request, AuditLogger $auditLogger): JsonResponse
    {
        $class = CatechesisClass::query()->create($request->validated());

        $auditLogger->log('class.created', $request->user(), $class);

        return (new CatechesisClassResource($class->load(['year', 'site', 'level'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(CatechesisClass $class): CatechesisClassResource
    {
        $this->authorize('view', $class);

        return new CatechesisClassResource($class->load(['year', 'site', 'level']));
    }

    public function update(UpdateCatechesisClassRequest $request, CatechesisClass $class, AuditLogger $auditLogger): CatechesisClassResource
    {
        $class->update($request->validated());

        $auditLogger->log('class.updated', $request->user(), $class);

        return new CatechesisClassResource($class->fresh(['year', 'site', 'level']));
    }

    public function destroy(Request $request, CatechesisClass $class, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('delete', $class);

        $auditLogger->log('class.deleted', $request->user(), $class);

        $class->delete();

        return response()->json(['message' => 'Classe supprimée.']);
    }
}
