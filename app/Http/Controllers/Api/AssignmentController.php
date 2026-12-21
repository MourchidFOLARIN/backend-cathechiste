<?php

namespace App\Http\Controllers\Api;

use App\Enums\AssignmentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Models\Assignment;
use App\Models\CatechesisClass;
use App\Models\CatechesisYear;
use App\Services\AuditLogger;
use App\Services\YearWriteGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * @group Affectations
 *
 * Nominations des catéchistes sur une classe et des responsables locaux sur un site. Une nomination se clôture, elle ne se modifie pas.
 *
 * @authenticated
 */
class AssignmentController extends Controller
{
    /**
     * Lister les affectations
     *
     * Par défaut, seules les affectations actives sont renvoyées.
     *
     * @queryParam catechesis_year_id int Filtrer par année de catéchèse. Example: 1
     * @queryParam type string Filtrer par type. Enum: catechiste, responsable_local Example: catechiste
     * @queryParam include_history boolean Inclure l'historique des nominations clôturées. Example: false
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "type": "catechiste",
     *       "user_id": 2,
     *       "catechesis_year_id": 1,
     *       "catechesis_class_id": 1,
     *       "site_id": 1,
     *       "is_active": true,
     *       "started_at": "2026-09-01T08:00:00.000000Z",
     *       "ended_at": null
     *     }
     *   ]
     * }
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Assignment::class);

        $query = Assignment::query()
            ->with(['user', 'year', 'catechesisClass.site', 'site'])
            ->when($request->integer('catechesis_year_id'), fn ($builder, $yearId) => $builder->where('catechesis_year_id', $yearId))
            ->when($request->filled('type'), fn ($builder) => $builder->where('type', $request->string('type')))
            ->when(! $request->boolean('include_history'), fn ($builder) => $builder->where('is_active', true));

        $user = $request->user();

        if ($user->isCatechiste()) {
            $query->where('user_id', $user->id);
        } elseif ($user->isResponsableLocal()) {
            $siteIds = $user->assignedSiteIds();
            $query->where(function ($inner) use ($siteIds, $user) {
                $inner->where('user_id', $user->id)
                    ->orWhereIn('site_id', $siteIds)
                    ->orWhereHas('catechesisClass', fn ($class) => $class->whereIn('site_id', $siteIds));
            });
        }

        return AssignmentResource::collection(
            $query->orderByDesc('started_at')->orderByDesc('id')->get()
        );
    }

    /**
     * Créer une affectation
     *
     * Nomme un catéchiste sur une classe ou un responsable local sur un site. L'affectation active précédente du même périmètre est clôturée.
     *
     * @response 201 {
     *   "data": {
     *     "id": 1,
     *     "type": "catechiste",
     *     "user_id": 2,
     *     "catechesis_year_id": 1,
     *     "catechesis_class_id": 1,
     *     "site_id": 1,
     *     "is_active": true,
     *     "started_at": "2026-09-01T08:00:00.000000Z",
     *     "ended_at": null
     *   }
     * }
     */
    public function store(StoreAssignmentRequest $request, AuditLogger $auditLogger, YearWriteGuard $yearWriteGuard): JsonResponse
    {
        $yearWriteGuard->assertNotClosed(
            CatechesisYear::query()->findOrFail($request->integer('catechesis_year_id')),
        );

        $assignment = DB::transaction(function () use ($request) {
            $type = $request->enum('type', AssignmentType::class);

            $previous = Assignment::query()
                ->where('type', $type)
                ->where('catechesis_year_id', $request->integer('catechesis_year_id'))
                ->where('is_active', true)
                ->when(
                    $type === AssignmentType::Catechiste,
                    fn ($query) => $query->where('catechesis_class_id', $request->integer('catechesis_class_id')),
                    fn ($query) => $query->where('site_id', $request->integer('site_id')),
                )
                ->get();

            foreach ($previous as $item) {
                $item->forceFill([
                    'is_active' => false,
                    'ended_at' => now(),
                ])->save();
            }

            $siteId = $request->integer('site_id') ?: null;

            if ($type === AssignmentType::Catechiste) {
                $siteId = CatechesisClass::query()->find($request->integer('catechesis_class_id'))?->site_id;
            }

            return Assignment::query()->create([
                'type' => $type,
                'user_id' => $request->integer('user_id'),
                'catechesis_year_id' => $request->integer('catechesis_year_id'),
                'catechesis_class_id' => $type === AssignmentType::Catechiste ? $request->integer('catechesis_class_id') : null,
                'site_id' => $siteId,
                'is_active' => true,
                'started_at' => now(),
            ]);
        });

        $auditLogger->log('assignment.created', $request->user(), $assignment);

        return (new AssignmentResource($assignment->load(['user', 'year', 'catechesisClass.site', 'site'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Afficher une affectation
     *
     * @urlParam assignment int required Identifiant de l'affectation. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "type": "catechiste",
     *     "user_id": 2,
     *     "catechesis_year_id": 1,
     *     "catechesis_class_id": 1,
     *     "site_id": 1,
     *     "is_active": true,
     *     "started_at": "2026-09-01T08:00:00.000000Z",
     *     "ended_at": null
     *   }
     * }
     */
    public function show(Assignment $assignment): AssignmentResource
    {
        $this->authorize('view', $assignment);

        return new AssignmentResource($assignment->load(['user', 'year', 'catechesisClass.site', 'site']));
    }

    /**
     * Mettre à jour une affectation
     *
     * Une nomination se clôture puis se recrée pour conserver l'historique.
     *
     * @urlParam assignment int required Identifiant de l'affectation. Example: 1
     *
     * @response 405 {
     *   "message": "Une nomination se clôture puis se recrée pour conserver l'historique."
     * }
     */
    public function update(Request $request, Assignment $assignment): JsonResponse
    {
        $this->authorize('update', $assignment);

        return response()->json(['message' => 'Une nomination se clôture puis se recrée pour conserver l\'historique.'], 405);
    }

    /**
     * Clôturer une affectation
     *
     * Termine la nomination sans supprimer l'historique.
     *
     * @urlParam assignment int required Identifiant de l'affectation. Example: 1
     *
     * @bodyParam reason string Motif de clôture. Example: Fin de mission.
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "type": "catechiste",
     *     "user_id": 2,
     *     "catechesis_year_id": 1,
     *     "catechesis_class_id": 1,
     *     "site_id": 1,
     *     "is_active": false,
     *     "started_at": "2026-09-01T08:00:00.000000Z",
     *     "ended_at": "2026-12-01T08:00:00.000000Z"
     *   }
     * }
     */
    public function destroy(Request $request, Assignment $assignment, AuditLogger $auditLogger, YearWriteGuard $yearWriteGuard): AssignmentResource
    {
        $this->authorize('delete', $assignment);
        $assignment->loadMissing('year');
        $yearWriteGuard->assertNotClosed($assignment->year);

        $assignment->forceFill([
            'is_active' => false,
            'ended_at' => now(),
        ])->save();

        $auditLogger->log('assignment.ended', $request->user(), $assignment, $request->input('reason'));

        return new AssignmentResource($assignment->fresh(['user', 'year', 'catechesisClass.site', 'site']));
    }
}
