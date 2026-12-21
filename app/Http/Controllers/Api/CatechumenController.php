<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckCatechumenDuplicateRequest;
use App\Http\Requests\StoreCatechumenRequest;
use App\Http\Requests\UpdateCatechumenRequest;
use App\Http\Resources\CatechumenResource;
use App\Models\Catechumen;
use App\Services\AccessScope;
use App\Services\AuditLogger;
use App\Services\CatechumenRegistrationService;
use App\Services\DuplicateCatechumenDetector;
use App\Support\NameNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatechumenController extends Controller
{
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Catechumen::class);

        $catechumens = $accessScope->constrainCatechumens(Catechumen::query(), $request->user())
            ->with(['user', 'enrollments.catechesisClass.site', 'enrollments.catechesisClass.level'])
            ->orderBy('last_name')
            ->orderBy('first_names')
            ->paginate(50);

        return CatechumenResource::collection($catechumens);
    }

    public function checkDuplicate(
        CheckCatechumenDuplicateRequest $request,
        DuplicateCatechumenDetector $detector,
    ): JsonResponse {
        $matches = $detector->find($request->validated('last_name'), $request->validated('birth_date'));

        return response()->json([
            'duplicate' => $matches->isNotEmpty(),
            'matches' => CatechumenResource::collection($matches),
        ]);
    }

    public function store(StoreCatechumenRequest $request, CatechumenRegistrationService $registrationService): JsonResponse
    {
        $result = $registrationService->register(
            $request->user(),
            $request->safe()->except(['photo']),
            $request->file('photo'),
        );

        return response()->json([
            'catechumen' => new CatechumenResource($result['catechumen']),
            'username' => $result['username'],
            'temporary_password' => $result['temporary_password'],
        ], 201);
    }

    public function show(Catechumen $catechumen): CatechumenResource
    {
        $this->authorize('view', $catechumen);

        return new CatechumenResource(
            $catechumen->load(['user', 'enrollments.catechesisClass.site', 'enrollments.catechesisClass.level', 'enrollments.year'])
        );
    }

    public function update(UpdateCatechumenRequest $request, Catechumen $catechumen, AuditLogger $auditLogger): CatechumenResource
    {
        $data = $request->safe()->except(['photo']);

        if (isset($data['last_name'])) {
            $data['normalized_last_name'] = NameNormalizer::normalize($data['last_name']);
        }

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('catechumens', 'public');
        }

        $catechumen->update($data);

        if (isset($data['first_names']) || isset($data['last_name'])) {
            $catechumen->user->update([
                'name' => trim($catechumen->first_names.' '.$catechumen->last_name),
            ]);
        }

        $auditLogger->log('catechumen.updated', $request->user(), $catechumen, $request->input('reason'));

        return new CatechumenResource($catechumen->fresh(['user', 'enrollments.catechesisClass']));
    }

    public function destroy(Catechumen $catechumen): JsonResponse
    {
        abort(405, 'Un catéchumène n\'est pas supprimé afin de conserver l\'historique.');
    }
}
