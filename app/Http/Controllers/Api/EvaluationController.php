<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEvaluationRequest;
use App\Http\Requests\UpdateEvaluationRequest;
use App\Http\Resources\EvaluationResource;
use App\Models\Evaluation;
use App\Services\AccessScope;
use App\Services\EvaluationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Évaluations
 *
 * Planification des devoirs par année, niveau ou classe. La création notifie les catéchistes et responsables concernés.
 *
 * @authenticated
 */
class EvaluationController extends Controller
{
    /**
     * Lister les évaluations
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam status string Filtrer par statut. Example: planned
     */
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Evaluation::class);

        $evaluations = $accessScope->constrainEvaluations(Evaluation::query(), $request->user())
            ->with(['year', 'levels', 'classes.site', 'classes.level'])
            ->when($request->integer('catechesis_year_id'), fn ($query, $yearId) => $query->where('catechesis_year_id', $yearId))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderBy('held_on')
            ->orderBy('id')
            ->paginate(50);

        return EvaluationResource::collection($evaluations);
    }

    /**
     * Planifier une évaluation
     *
     * @response 201 {"data": {"id": 1, "title": "Devoir n°1", "held_on": "2026-11-15", "max_score": 20, "coefficient": 1, "status": "planned"}}
     */
    public function store(StoreEvaluationRequest $request, EvaluationService $evaluationService): JsonResponse
    {
        $evaluation = $evaluationService->create($request->user(), $request->validated(), $request->validated('reason'));

        return (new EvaluationResource($evaluation))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Afficher une évaluation
     *
     * @urlParam evaluation int required Identifiant de l'évaluation. Example: 1
     */
    public function show(Evaluation $evaluation): EvaluationResource
    {
        $this->authorize('view', $evaluation);

        return new EvaluationResource($evaluation->load(['year', 'levels', 'classes.site', 'classes.level']));
    }

    /**
     * Modifier une évaluation
     *
     * @urlParam evaluation int required Identifiant de l'évaluation. Example: 1
     */
    public function update(UpdateEvaluationRequest $request, Evaluation $evaluation, EvaluationService $evaluationService): EvaluationResource
    {
        return new EvaluationResource(
            $evaluationService->update($request->user(), $evaluation, $request->validated(), $request->validated('reason'))
        );
    }

    /**
     * Annuler une évaluation
     *
     * @urlParam evaluation int required Identifiant de l'évaluation. Example: 1
     */
    public function destroy(Request $request, Evaluation $evaluation, EvaluationService $evaluationService): EvaluationResource
    {
        $this->authorize('cancel', $evaluation);

        return new EvaluationResource(
            $evaluationService->cancel($request->user(), $evaluation, $request->string('reason')->toString() ?: null)
        );
    }
}
