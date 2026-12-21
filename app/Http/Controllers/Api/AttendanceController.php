<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Requests\StoreBulkAttendanceRequest;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Services\AccessScope;
use App\Services\AttendanceIndicatorService;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Présences
 *
 * Saisie des présences aux séances et aux messes, consultation, indicateurs d'assiduité et alertes d'absentéisme.
 *
 * @authenticated
 */
class AttendanceController extends Controller
{
    /**
     * Lister les présences
     *
     * @queryParam enrollment_id int Filtrer par inscription. Example: 1
     * @queryParam catechesis_session_id int Filtrer par séance. Example: 1
     * @queryParam mass_id int Filtrer par messe. Example: 1
     * @queryParam status string Filtrer par statut. Example: absent
     */
    public function index(Request $request, AccessScope $accessScope): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Attendance::class);

        $attendances = $accessScope->constrainAttendances(Attendance::query(), $request->user())
            ->with(['enrollment.catechumen', 'catechesisSession', 'mass'])
            ->when($request->integer('enrollment_id'), fn ($query, $id) => $query->where('enrollment_id', $id))
            ->when($request->integer('catechesis_session_id'), fn ($query, $id) => $query->where('catechesis_session_id', $id))
            ->when($request->integer('mass_id'), fn ($query, $id) => $query->where('mass_id', $id))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByDesc('id')
            ->paginate(50);

        return AttendanceResource::collection($attendances);
    }

    /**
     * Enregistrer une présence
     *
     * @response 201 {"data": {"id": 1, "enrollment_id": 1, "status": "present"}}
     */
    public function store(StoreAttendanceRequest $request, AttendanceService $attendanceService): JsonResponse
    {
        $result = $attendanceService->upsert($request->user(), $request->validated(), $request->validated('reason'));

        return (new AttendanceResource($result['attendance']))
            ->response()
            ->setStatusCode($result['created'] ? 201 : 200);
    }

    /**
     * Enregistrer les présences d'une séance ou d'une messe
     *
     * @response 200 {"data": [{"id": 1, "enrollment_id": 1, "status": "present"}]}
     */
    public function storeBulk(StoreBulkAttendanceRequest $request, AttendanceService $attendanceService): JsonResponse
    {
        $records = [];

        foreach ($request->validated('records') as $record) {
            $enrollment = Enrollment::query()->findOrFail($record['enrollment_id']);
            $this->authorize('recordFor', [Attendance::class, $enrollment]);

            $result = $attendanceService->upsert($request->user(), [
                ...$record,
                'catechesis_session_id' => $request->validated('catechesis_session_id'),
                'mass_id' => $request->validated('mass_id'),
            ], $record['reason'] ?? null);

            $records[] = $result['attendance'];
        }

        return AttendanceResource::collection(collect($records))->response();
    }

    /**
     * Afficher une présence
     *
     * @urlParam attendance int required Identifiant de la présence. Example: 1
     */
    public function show(Attendance $attendance): AttendanceResource
    {
        $this->authorize('view', $attendance);

        return new AttendanceResource($attendance->load(['enrollment.catechumen', 'catechesisSession', 'mass']));
    }

    /**
     * Corriger une présence
     *
     * Le motif est obligatoire (RG-04). Aucune modification n'est possible sur une année clôturée (RG-03).
     *
     * @urlParam attendance int required Identifiant de la présence. Example: 1
     */
    public function update(UpdateAttendanceRequest $request, Attendance $attendance, AttendanceService $attendanceService): AttendanceResource
    {
        return new AttendanceResource(
            $attendanceService->update($request->user(), $attendance, $request->validated(), $request->validated('reason'))
        );
    }

    /**
     * Indicateurs d'assiduité
     *
     * Le taux exclut les absences justifiées, en attendant la validation paroissiale du § 10.
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     * @queryParam enrollment_id int Filtrer par inscription. Example: 1
     */
    public function indicators(Request $request, AttendanceIndicatorService $indicatorService): JsonResponse
    {
        $this->authorize('viewIndicators', Attendance::class);

        return response()->json($indicatorService->indicators(
            $request->user(),
            $request->integer('catechesis_year_id') ?: null,
            $request->integer('catechesis_class_id') ?: null,
            $request->integer('enrollment_id') ?: null,
        ));
    }

    /**
     * Alertes d'absentéisme
     *
     * @queryParam catechesis_year_id int Filtrer par année. Example: 1
     * @queryParam catechesis_class_id int Filtrer par classe. Example: 1
     */
    public function alerts(Request $request, AttendanceIndicatorService $indicatorService): JsonResponse
    {
        $this->authorize('viewIndicators', Attendance::class);

        return response()->json($indicatorService->alerts(
            $request->user(),
            $request->integer('catechesis_year_id') ?: null,
            $request->integer('catechesis_class_id') ?: null,
        ));
    }
}
