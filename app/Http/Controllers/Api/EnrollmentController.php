<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnrollmentRequest;
use App\Http\Requests\TransferEnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\CatechesisClass;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Services\AccessScope;
use App\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Inscriptions
 *
 * Inscription d'un catéchumène dans une classe et transfert vers une autre classe.
 *
 * @authenticated
 */
class EnrollmentController extends Controller
{
    /**
     * Lister les inscriptions
     *
     * Pagination de 50 éléments, limitée au périmètre de l'utilisateur.
     *
     * @queryParam page int Numéro de page. Example: 1
     * @queryParam catechesis_year_id int Filtrer par année de catéchèse. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     * @queryParam status string Filtrer par statut. Enum: active, transferred, withdrawn Example: active
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "catechumen_id": 8,
     *       "catechesis_class_id": 1,
     *       "catechesis_year_id": 1,
     *       "status": "active",
     *       "enrolled_at": "2026-09-05T08:00:00.000000Z",
     *       "ended_at": null
     *     }
     *   ],
     *   "meta": {"current_page": 1, "per_page": 50, "total": 1}
     * }
     */
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Enrollment::class);

        $enrollments = $accessScope->constrainEnrollments(Enrollment::query(), $request->user())
            ->with(['catechumen.user', 'catechesisClass.site', 'catechesisClass.level', 'year'])
            ->when($request->integer('catechesis_year_id'), fn ($query, $yearId) => $query->where('catechesis_year_id', $yearId))
            ->when($request->integer('catechesis_class_id'), fn ($query, $classId) => $query->where('catechesis_class_id', $classId))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByDesc('enrolled_at')
            ->orderByDesc('id')
            ->paginate(50);

        return EnrollmentResource::collection($enrollments);
    }

    /**
     * Créer une inscription
     *
     * Inscrit un catéchumène existant dans une classe d'une année ouverte.
     *
     * @response 201 {
     *   "data": {
     *     "id": 1,
     *     "catechumen_id": 8,
     *     "catechesis_class_id": 1,
     *     "catechesis_year_id": 1,
     *     "status": "active",
     *     "enrolled_at": "2026-09-05T08:00:00.000000Z",
     *     "ended_at": null
     *   }
     * }
     */
    public function store(StoreEnrollmentRequest $request, EnrollmentService $enrollmentService): JsonResponse
    {
        $enrollment = $enrollmentService->enroll(
            $request->user(),
            Catechumen::query()->findOrFail($request->integer('catechumen_id')),
            CatechesisClass::query()->findOrFail($request->integer('catechesis_class_id')),
            $request->validated('reason'),
        );

        return (new EnrollmentResource($enrollment))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Afficher une inscription
     *
     * @urlParam enrollment int required Identifiant de l'inscription. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "catechumen_id": 8,
     *     "catechesis_class_id": 1,
     *     "catechesis_year_id": 1,
     *     "status": "active",
     *     "enrolled_at": "2026-09-05T08:00:00.000000Z",
     *     "ended_at": null
     *   }
     * }
     */
    public function show(Enrollment $enrollment): EnrollmentResource
    {
        $this->authorize('view', $enrollment);

        return new EnrollmentResource(
            $enrollment->load(['catechumen.user', 'catechesisClass.site', 'catechesisClass.level', 'year', 'transferredFrom'])
        );
    }

    /**
     * Transférer une inscription
     *
     * Clôture l'inscription courante et crée une nouvelle inscription dans la classe de destination. Le motif est obligatoire.
     *
     * @urlParam enrollment int required Identifiant de l'inscription. Example: 1
     *
     * @response 201 {
     *   "data": {
     *     "id": 2,
     *     "catechumen_id": 8,
     *     "catechesis_class_id": 2,
     *     "catechesis_year_id": 1,
     *     "status": "active",
     *     "transferred_from_enrollment_id": 1,
     *     "transfer_reason": "Changement de station.",
     *     "enrolled_at": "2026-10-01T08:00:00.000000Z",
     *     "ended_at": null
     *   }
     * }
     */
    public function transfer(
        TransferEnrollmentRequest $request,
        Enrollment $enrollment,
        EnrollmentService $enrollmentService,
    ): JsonResponse {
        $newEnrollment = $enrollmentService->transfer(
            $request->user(),
            $enrollment,
            CatechesisClass::query()->findOrFail($request->integer('catechesis_class_id')),
            $request->validated('reason'),
        );

        return (new EnrollmentResource($newEnrollment))
            ->response()
            ->setStatusCode(201);
    }
}
