<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Catechumen;
use App\Policies\ReportPolicy;
use App\Services\CatechumenHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Historique
 *
 * Historique pluriannuel d'un catéchumène : niveau, classe, catéchiste, résultats et lien vers l'attestation de niveau 5 (F-CONS-2, F-CONS-4).
 *
 * @authenticated
 */
class CatechumenHistoryController extends Controller
{
    /**
     * Historique d'un catéchumène
     *
     * Pour une année clôturée, les noms de classe, de site et de catéchiste ainsi que les résultats proviennent exclusivement des snapshots figés.
     *
     * @urlParam catechumen int required Identifiant du catéchumène. Example: 1
     *
     * @response 200 {"data": {"catechumen": {"id": 1, "last_name": "Koffi", "first_names": "Awa"}, "years": [{"year_name": "2026-2027", "class_name": "Niveau 1 A", "weighted_average": 14, "attendance_rate": 100, "decision": "admis"}], "attestation": null}}
     */
    public function show(
        Request $request,
        Catechumen $catechumen,
        CatechumenHistoryService $catechumenHistoryService,
        ReportPolicy $reportPolicy,
    ): JsonResponse {
        abort_unless($reportPolicy->viewHistory($request->user(), $catechumen), 403);

        return response()->json([
            'data' => $catechumenHistoryService->forCatechumen($request->user(), $catechumen),
        ]);
    }
}
