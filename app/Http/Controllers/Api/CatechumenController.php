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

/**
 * @group Catéchumènes
 *
 * Fiches des catéchumènes, détection de doublons et inscription initiale. Un catéchumène n'est pas supprimé.
 *
 * @authenticated
 */
class CatechumenController extends Controller
{
    /**
     * Lister les catéchumènes
     *
     * Pagination de 50 éléments, limitée au périmètre de l'utilisateur.
     *
     * @queryParam page int Numéro de page. Example: 1
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 8,
     *       "last_name": "Koffi",
     *       "first_names": "Awa Marie",
     *       "birth_date": "2014-04-12",
     *       "birth_place": "Cotonou",
     *       "sex": "F",
     *       "guardian_contact": "97000000",
     *       "email": null,
     *       "is_baptized": true,
     *       "baptism_date": "2014-06-01",
     *       "baptism_parish": "Saint Michel",
     *       "photo_url": null
     *     }
     *   ],
     *   "meta": {"current_page": 1, "per_page": 50, "total": 1}
     * }
     */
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

    /**
     * Vérifier un doublon
     *
     * Recherche un catéchumène existant à partir du nom et de la date de naissance, avant inscription.
     *
     * @response 200 {
     *   "duplicate": false,
     *   "matches": []
     * }
     */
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

    /**
     * Inscrire un catéchumène
     *
     * Crée la fiche, le compte utilisateur associé et l'inscription dans la classe. La photo est facultative (`multipart/form-data`).
     *
     * @response 201 {
     *   "catechumen": {
     *     "id": 8,
     *     "last_name": "Koffi",
     *     "first_names": "Awa Marie",
     *     "birth_date": "2014-04-12",
     *     "birth_place": "Cotonou",
     *     "sex": "F",
     *     "guardian_contact": "97000000",
     *     "email": null,
     *     "is_baptized": true,
     *     "baptism_date": "2014-06-01",
     *     "baptism_parish": "Saint Michel",
     *     "photo_url": null
     *   },
     *   "username": "awa.koffi",
     *   "temporary_password": "Temp-Pass-789"
     * }
     */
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

    /**
     * Afficher un catéchumène
     *
     * @urlParam catechumen int required Identifiant du catéchumène. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 8,
     *     "last_name": "Koffi",
     *     "first_names": "Awa Marie",
     *     "birth_date": "2014-04-12",
     *     "birth_place": "Cotonou",
     *     "sex": "F",
     *     "guardian_contact": "97000000",
     *     "email": null,
     *     "is_baptized": true,
     *     "baptism_date": "2014-06-01",
     *     "baptism_parish": "Saint Michel",
     *     "photo_url": null
     *   }
     * }
     */
    public function show(Catechumen $catechumen): CatechumenResource
    {
        $this->authorize('view', $catechumen);

        return new CatechumenResource(
            $catechumen->load(['user', 'enrollments.catechesisClass.site', 'enrollments.catechesisClass.level', 'enrollments.year'])
        );
    }

    /**
     * Mettre à jour un catéchumène
     *
     * @urlParam catechumen int required Identifiant du catéchumène. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 8,
     *     "last_name": "Koffi",
     *     "first_names": "Awa Marie",
     *     "birth_date": "2014-04-12",
     *     "birth_place": "Cotonou",
     *     "sex": "F",
     *     "guardian_contact": "97000000",
     *     "email": null,
     *     "is_baptized": true,
     *     "baptism_date": "2014-06-01",
     *     "baptism_parish": "Saint Michel",
     *     "photo_url": null
     *   }
     * }
     */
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

    /**
     * Supprimer un catéchumène
     *
     * Un catéchumène n'est pas supprimé afin de conserver l'historique.
     *
     * @urlParam catechumen int required Identifiant du catéchumène. Example: 1
     *
     * @response 405 {
     *   "message": "Un catéchumène n'est pas supprimé afin de conserver l'historique."
     * }
     */
    public function destroy(Catechumen $catechumen): JsonResponse
    {
        abort(405, 'Un catéchumène n\'est pas supprimé afin de conserver l\'historique.');
    }
}
