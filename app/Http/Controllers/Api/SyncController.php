<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncBatchRequest;
use App\Http\Resources\SyncConflictResource;
use App\Models\SyncConflict;
use App\Services\OfflineSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Synchronisation
 *
 * Rejeu idempotent des saisies hors-ligne. En cas de conflit, la saisie la plus récente (`client_updated_at`) gagne et les deux versions sont conservées.
 *
 * @authenticated
 */
class SyncController extends Controller
{
    /**
     * Synchroniser un lot de saisies hors-ligne
     *
     * @response 200 {"results": [{"client_uuid": "550e8400-e29b-41d4-a716-446655440000", "resource": "attendance", "status": "applied", "created": true, "conflict": false}]}
     */
    public function store(SyncBatchRequest $request, OfflineSyncService $offlineSyncService): JsonResponse
    {
        return response()->json(
            $offlineSyncService->sync($request->user(), $request->validated('operations'))
        );
    }

    /**
     * Lister les conflits de synchronisation
     *
     * @queryParam resource_type string Filtrer par type de ressource. Example: attendance
     */
    public function conflicts(Request $request): AnonymousResourceCollection
    {
        abort_unless(
            $request->user()->isCurePrincipal()
            || $request->user()->isDirecteurParoissial()
            || $request->user()->isResponsableLocal()
            || $request->user()->isCatechiste(),
            403,
        );

        $conflicts = SyncConflict::query()
            ->when(! $request->user()->isCurePrincipal() && ! $request->user()->isDirecteurParoissial(), function ($query) use ($request): void {
                $query->where('user_id', $request->user()->id);
            })
            ->when($request->filled('resource_type'), fn ($query) => $query->where('resource_type', $request->string('resource_type')))
            ->orderByDesc('id')
            ->paginate(50);

        return SyncConflictResource::collection($conflicts);
    }
}
