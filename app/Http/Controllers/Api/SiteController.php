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

class SiteController extends Controller
{
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Site::class);

        $sites = $accessScope->constrainSites(Site::query(), $request->user())
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return SiteResource::collection($sites);
    }

    public function store(StoreSiteRequest $request, AuditLogger $auditLogger): JsonResponse
    {
        $site = Site::query()->create($request->validated());

        $auditLogger->log('site.created', $request->user(), $site);

        return (new SiteResource($site))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Site $site): SiteResource
    {
        $this->authorize('view', $site);

        return new SiteResource($site);
    }

    public function update(UpdateSiteRequest $request, Site $site, AuditLogger $auditLogger): SiteResource
    {
        $site->update($request->validated());

        $auditLogger->log('site.updated', $request->user(), $site);

        return new SiteResource($site->fresh());
    }

    public function destroy(Request $request, Site $site, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorize('delete', $site);

        $auditLogger->log('site.deleted', $request->user(), $site);

        $site->delete();

        return response()->json(['message' => 'Site supprimé.']);
    }
}
