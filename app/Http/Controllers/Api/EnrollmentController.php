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

class EnrollmentController extends Controller
{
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

    public function show(Enrollment $enrollment): EnrollmentResource
    {
        $this->authorize('view', $enrollment);

        return new EnrollmentResource(
            $enrollment->load(['catechumen.user', 'catechesisClass.site', 'catechesisClass.level', 'year', 'transferredFrom'])
        );
    }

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
