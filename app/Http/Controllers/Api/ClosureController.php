<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CloseYearRequest;
use App\Http\Resources\CatechesisYearResource;
use App\Models\CatechesisYear;
use App\Services\YearClosureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * @group Clôture
 *
 * Contrôle de complétude et clôture définitive de l'année par le curé.
 *
 * @authenticated
 */
class ClosureController extends Controller
{
    /**
     * Contrôler la complétude
     *
     * Retourne la liste structurée des anomalies avec un lien de correction. La clôture reste bloquée tant que la liste n'est pas vide.
     *
     * @urlParam year int required Identifiant de l'année. Example: 1
     *
     * @response 200 {"complete": false, "anomalies": [{"type": "missing_grade", "message": "Une évaluation planifiée n'a pas toutes ses notes.", "evaluation_id": 1, "enrollment_id": 1, "correction": {"method": "POST", "path": "/api/grades"}}]}
     */
    public function check(CatechesisYear $year, YearClosureService $yearClosureService): JsonResponse
    {
        $this->authorize('checkClosure', $year);

        return response()->json($yearClosureService->check($year));
    }

    /**
     * Clôturer l'année
     *
     * Verrouille l'année, fige les snapshots, promeut les admis des niveaux 1 à 4, maintient les refusés, archive et délivre l'attestation des admis de niveau 5.
     *
     * @urlParam year int required Identifiant de l'année. Example: 1
     *
     * @response 422 {"message": "La clôture est bloquée tant que des anomalies subsistent.", "complete": false, "anomalies": []}
     */
    public function close(CloseYearRequest $request, CatechesisYear $year, YearClosureService $yearClosureService): JsonResponse
    {
        $check = $yearClosureService->check($year);

        if (! $check['complete']) {
            return response()->json([
                'message' => 'La clôture est bloquée tant que des anomalies subsistent.',
                ...$check,
            ], 422);
        }

        try {
            $closed = $yearClosureService->close($request->user(), $year, $request->validated('reason'));
        } catch (ValidationException $exception) {
            $latest = $yearClosureService->check($year->fresh());

            return response()->json([
                'message' => collect($exception->errors())->flatten()->first() ?? 'La clôture est impossible.',
                ...$latest,
            ], 422);
        }

        return (new CatechesisYearResource($closed))->response();
    }
}
