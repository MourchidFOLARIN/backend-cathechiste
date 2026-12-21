<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSiteRequest;
use App\Http\Requests\UpdateSiteRequest;
use App\Http\Resources\SiteResource;
use App\Models\Site;
use App\Services\AccessScope;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Sites
 *
 * Paroisse et stations de catéchèse. La liste est filtrée selon le périmètre de l'utilisateur.
 *
 * @authenticated
 */
class SiteController extends Controller
{
    /**
     * Lister les sites
     *
     * @response 200 {
     *   "data": [
     *     {"id": 1, "name": "Paroisse", "type": "paroisse", "address": null, "is_active": true},
     *     {"id": 2, "name": "Station Saint-Joseph", "type": "station", "address": null, "is_active": true}
     *   ]
     * }
     */
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Site::class);

        $sites = $accessScope->constrainSites(Site::query(), $request->user())
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return SiteResource::collection($sites);
    }

    /**
     * Créer un site
     *
     * @response 201 {
     *   "data": {"id": 5, "name": "Station Sainte Rita", "type": "station", "address": "Quartier Zogbo, Cotonou", "is_active": true}
     * }
     */
    public function store(StoreSiteRequest $request, AuditLogger $auditLogger): JsonResponse
    {
        $site = Site::query()->create($request->validated());

        $auditLogger->log('site.created', $request->user(), $site);

        return (new SiteResource($site))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Afficher un site
     *
     * @urlParam site int required Identifiant du site. Example: 1
     *
     * @response 200 {
     *   "data": {"id": 1, "name": "Paroisse", "type": "paroisse", "address": null, "is_active": true}
     * }
     */
    public function show(Site $site): SiteResource
    {
        $this->authorize('view', $site);

        return new SiteResource($site);
    }

    /**
     * Mettre à jour un site
     *
     * @urlParam site int required Identifiant du site. Example: 1
     *
     * @response 200 {
     *   "data": {"id": 2, "name": "Station Saint-Joseph", "type": "station", "address": "Cotonou", "is_active": true}
     * }
     */
    public function update(UpdateSiteRequest $request, Site $site, AuditLogger $auditLogger): SiteResource
    {
        $site->update($request->validated());

        $auditLogger->log('site.updated', $request->user(), $site);

        return new SiteResource($site->fresh());
    }

    /**
     * Supprimer un site
     *
     * @urlParam site int required Identifiant du site. Example: 1
     *
     * @response 200 {
     *   "message": "Site supprimé."
     * }
     */
    public function destroy(Request $request, Site $site, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('delete', $site);

        $auditLogger->log('site.deleted', $request->user(), $site);

        $site->delete();

        return response()->json(['message' => 'Site supprimé.']);
    }
}
