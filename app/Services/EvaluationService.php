<?php

namespace App\Services;

use App\Enums\AssignmentType;
use App\Enums\EvaluationStatus;
use App\Models\Assignment;
use App\Models\CatechesisClass;
use App\Models\CatechesisYear;
use App\Models\Evaluation;
use App\Models\User;
use App\Notifications\EvaluationScheduled;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EvaluationService
{
    public function __construct(
        private YearWriteGuard $yearWriteGuard,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $actor, array $attributes, ?string $reason = null): Evaluation
    {
        $year = CatechesisYear::query()->findOrFail($attributes['catechesis_year_id']);
        $this->yearWriteGuard->assertWritable($year);

        $levelIds = $this->normalizeIds($attributes['level_ids'] ?? []);
        $classIds = $this->normalizeIds($attributes['catechesis_class_ids'] ?? []);
        $this->assertTargets($year, $levelIds, $classIds);

        $evaluation = DB::transaction(function () use ($actor, $attributes, $year, $levelIds, $classIds, $reason) {
            $evaluation = Evaluation::query()->create([
                'catechesis_year_id' => $year->id,
                'title' => $attributes['title'],
                'held_on' => $attributes['held_on'],
                'max_score' => $attributes['max_score'] ?? 20,
                'coefficient' => $attributes['coefficient'] ?? 1,
                'status' => EvaluationStatus::Planned,
                'created_by' => $actor->id,
            ]);

            $evaluation->levels()->sync($levelIds);
            $evaluation->classes()->sync($classIds);

            $this->auditLogger->log('evaluation.created', $actor, $evaluation, $reason);

            return $evaluation;
        });

        $this->notifyConcernedUsers($evaluation->fresh(['year', 'levels', 'classes.site']), 'created');

        return $evaluation->fresh(['year', 'levels', 'classes.site', 'classes.level']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $actor, Evaluation $evaluation, array $attributes, ?string $reason = null): Evaluation
    {
        $evaluation->loadMissing('year');
        $this->yearWriteGuard->assertWritable($evaluation->year);

        if ($evaluation->status === EvaluationStatus::Cancelled) {
            throw ValidationException::withMessages([
                'evaluation' => ['Une évaluation annulée ne peut plus être modifiée.'],
            ]);
        }

        $levelIds = array_key_exists('level_ids', $attributes)
            ? $this->normalizeIds($attributes['level_ids'] ?? [])
            : $evaluation->levels()->pluck('levels.id')->all();
        $classIds = array_key_exists('catechesis_class_ids', $attributes)
            ? $this->normalizeIds($attributes['catechesis_class_ids'] ?? [])
            : $evaluation->classes()->pluck('catechesis_classes.id')->all();
        $this->assertTargets($evaluation->year, $levelIds, $classIds);

        DB::transaction(function () use ($actor, $evaluation, $attributes, $levelIds, $classIds, $reason): void {
            $evaluation->fill([
                'title' => $attributes['title'] ?? $evaluation->title,
                'held_on' => $attributes['held_on'] ?? $evaluation->held_on,
                'max_score' => $attributes['max_score'] ?? $evaluation->max_score,
                'coefficient' => $attributes['coefficient'] ?? $evaluation->coefficient,
            ])->save();

            $evaluation->levels()->sync($levelIds);
            $evaluation->classes()->sync($classIds);

            $this->auditLogger->log('evaluation.updated', $actor, $evaluation, $reason);
        });

        $evaluation = $evaluation->fresh(['year', 'levels', 'classes.site', 'classes.level']);
        $this->notifyConcernedUsers($evaluation, 'updated');

        return $evaluation;
    }

    public function cancel(User $actor, Evaluation $evaluation, ?string $reason = null): Evaluation
    {
        $evaluation->loadMissing('year');
        $this->yearWriteGuard->assertWritable($evaluation->year);

        $evaluation->forceFill(['status' => EvaluationStatus::Cancelled])->save();
        $this->auditLogger->log('evaluation.cancelled', $actor, $evaluation, $reason);

        $evaluation = $evaluation->fresh(['year', 'levels', 'classes.site', 'classes.level']);
        $this->notifyConcernedUsers($evaluation, 'cancelled');

        return $evaluation;
    }

    /**
     * @return list<CatechesisClass>
     */
    public function concernedClasses(Evaluation $evaluation): array
    {
        $evaluation->loadMissing(['classes', 'levels']);

        $query = CatechesisClass::query()->where('catechesis_year_id', $evaluation->catechesis_year_id);

        if ($evaluation->classes->isNotEmpty()) {
            $query->whereIn('id', $evaluation->classes->pluck('id'));
        } elseif ($evaluation->levels->isNotEmpty()) {
            $query->whereIn('level_id', $evaluation->levels->pluck('id'));
        }

        return $query->with('site')->get()->all();
    }

    private function notifyConcernedUsers(Evaluation $evaluation, string $event): void
    {
        $classes = collect($this->concernedClasses($evaluation));
        $classIds = $classes->pluck('id')->all();
        $siteIds = $classes->pluck('site_id')->unique()->all();

        $userIds = Assignment::query()
            ->where('catechesis_year_id', $evaluation->catechesis_year_id)
            ->where('is_active', true)
            ->where(function ($query) use ($classIds, $siteIds): void {
                $query->where(function ($catechists) use ($classIds): void {
                    $catechists->where('type', AssignmentType::Catechiste)
                        ->whereIn('catechesis_class_id', $classIds);
                })->orWhere(function ($responsables) use ($siteIds): void {
                    $responsables->where('type', AssignmentType::ResponsableLocal)
                        ->whereIn('site_id', $siteIds);
                });
            })
            ->pluck('user_id')
            ->unique()
            ->all();

        User::query()
            ->whereIn('id', $userIds)
            ->where('is_active', true)
            ->each(function (User $user) use ($evaluation, $event): void {
                $user->notify(new EvaluationScheduled($evaluation, $event));
            });
    }

    /**
     * @param  list<int>  $levelIds
     * @param  list<int>  $classIds
     */
    private function assertTargets(CatechesisYear $year, array $levelIds, array $classIds): void
    {
        if ($levelIds === [] && $classIds === []) {
            throw ValidationException::withMessages([
                'level_ids' => ['Indiquez au moins un niveau ou une classe concernée.'],
            ]);
        }

        if ($classIds !== []) {
            $count = CatechesisClass::query()
                ->where('catechesis_year_id', $year->id)
                ->whereIn('id', $classIds)
                ->count();

            if ($count !== count($classIds)) {
                throw ValidationException::withMessages([
                    'catechesis_class_ids' => ['Toutes les classes doivent appartenir à l\'année de l\'évaluation.'],
                ]);
            }
        }
    }

    /**
     * @return list<int>
     */
    private function normalizeIds(mixed $ids): array
    {
        if (! is_array($ids)) {
            return [];
        }

        return collect($ids)->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
