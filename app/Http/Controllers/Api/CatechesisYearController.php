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

class CatechesisYearController extends Controller
{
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

    public function store(StoreCatechesisYearRequest $request, YearLifecycleService $yearLifecycleService): JsonResponse
    {
        $year = $yearLifecycleService->create(
            $request->user(),
            $request->safe()->only(['name', 'starts_on', 'ends_on']),
            $request->validated('settings'),
            $request->validated('reason'),
        );

        return (new CatechesisYearResource($year))
            ->response()
            ->setStatusCode(201);
    }

    public function show(CatechesisYear $year): CatechesisYearResource
    {
        $this->authorize('view', $year);

        return new CatechesisYearResource($year->load('levelSettings.level'));
    }

    public function update(UpdateCatechesisYearRequest $request, CatechesisYear $year, AuditLogger $auditLogger): CatechesisYearResource
    {
        $year->update($request->safe()->only(['name', 'starts_on', 'ends_on']));

        $auditLogger->log('year.updated', $request->user(), $year, $request->validated('reason'));

        return new CatechesisYearResource($year->fresh('levelSettings.level'));
    }

    public function destroy(CatechesisYear $year): JsonResponse
    {
        $this->authorize('delete', $year);

        return response()->json(['message' => 'Une année de catéchèse ne peut pas être supprimée.'], 405);
    }

    public function proposedSettings(CatechesisYear $year, YearLifecycleService $yearLifecycleService): JsonResponse
    {
        $this->authorize('view', $year);

        return response()->json([
            'data' => $yearLifecycleService->proposedSettings($year),
        ]);
    }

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

    public function launch(
        LaunchCatechesisYearRequest $request,
        CatechesisYear $year,
        YearLifecycleService $yearLifecycleService,
    ): CatechesisYearResource {
        $year = $yearLifecycleService->launch($request->user(), $year, $request->validated('reason'));

        return new CatechesisYearResource($year);
    }
}
