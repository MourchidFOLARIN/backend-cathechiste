<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGradeRequest;
use App\Http\Requests\UpdateGradeRequest;
use App\Http\Resources\GradeResource;
use App\Models\Grade;
use App\Services\AccessScope;
use App\Services\GradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Notes
 *
 * Saisie et correction des notes. Une absence à l'évaluation est enregistrée avec le statut `absent`.
 *
 * @authenticated
 */
class GradeController extends Controller
{
    /**
     * Lister les notes
     *
     * @queryParam evaluation_id int Filtrer par évaluation. Example: 1
     * @queryParam enrollment_id int Filtrer par inscription. Example: 1
     */
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Grade::class);

        $grades = $accessScope->constrainGrades(Grade::query(), $request->user())
            ->with(['evaluation', 'enrollment.catechumen'])
            ->when($request->integer('evaluation_id'), fn ($query, $id) => $query->where('evaluation_id', $id))
            ->when($request->integer('enrollment_id'), fn ($query, $id) => $query->where('enrollment_id', $id))
            ->orderByDesc('id')
            ->paginate(50);

        return GradeResource::collection($grades);
    }

    /**
     * Saisir une note
     *
     * @response 201 {"data": {"id": 1, "evaluation_id": 1, "enrollment_id": 1, "score": 14.5, "status": "graded"}}
     */
    public function store(StoreGradeRequest $request, GradeService $gradeService): JsonResponse
    {
        $result = $gradeService->upsert($request->user(), $request->validated(), $request->validated('reason'));

        return (new GradeResource($result['grade']))
            ->response()
            ->setStatusCode($result['created'] ? 201 : 200);
    }

    /**
     * Afficher une note
     *
     * @urlParam grade int required Identifiant de la note. Example: 1
     */
    public function show(Grade $grade): GradeResource
    {
        $this->authorize('view', $grade);

        return new GradeResource($grade->load(['evaluation', 'enrollment.catechumen']));
    }

    /**
     * Corriger une note
     *
     * Le motif est obligatoire (RG-04).
     *
     * @urlParam grade int required Identifiant de la note. Example: 1
     */
    public function update(UpdateGradeRequest $request, Grade $grade, GradeService $gradeService): GradeResource
    {
        return new GradeResource(
            $gradeService->update($request->user(), $grade, $request->validated(), $request->validated('reason'))
        );
    }

    /**
     * Suppression non autorisée
     *
     * @urlParam grade int required Identifiant de la note. Example: 1
     *
     * @response 405 {"message": "La suppression d'une note n'est pas autorisée."}
     */
    public function destroy(Grade $grade): JsonResponse
    {
        $this->authorize('view', $grade);

        return response()->json(['message' => 'La suppression d\'une note n\'est pas autorisée.'], 405);
    }
}
