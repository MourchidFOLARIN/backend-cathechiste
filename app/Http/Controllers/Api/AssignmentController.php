<?php

namespace App\Http\Controllers\Api;

use App\Enums\AssignmentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Models\Assignment;
use App\Models\CatechesisClass;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AssignmentController extends Controller
{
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

    public function store(StoreAssignmentRequest $request, AuditLogger $auditLogger): JsonResponse
    {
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

    public function show(Assignment $assignment): AssignmentResource
    {
        $this->authorize('view', $assignment);

        return new AssignmentResource($assignment->load(['user', 'year', 'catechesisClass.site', 'site']));
    }

    public function update(Request $request, Assignment $assignment): JsonResponse
    {
        $this->authorize('update', $assignment);

        return response()->json(['message' => 'Une nomination se clôture puis se recrée pour conserver l\'historique.'], 405);
    }

    public function destroy(Request $request, Assignment $assignment, AuditLogger $auditLogger): AssignmentResource
    {
        $this->authorize('delete', $assignment);

        $assignment->forceFill([
            'is_active' => false,
            'ended_at' => now(),
        ])->save();

        $auditLogger->log('assignment.ended', $request->user(), $assignment, $request->input('reason'));

        return new AssignmentResource($assignment->fresh(['user', 'year', 'catechesisClass.site', 'site']));
    }
}
