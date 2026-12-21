<?php

namespace App\Services;

use App\Enums\CatechesisYearStatus;
use App\Enums\Decision;
use App\Enums\EnrollmentStatus;
use App\Enums\PendingEnrollmentKind;
use App\Enums\PendingEnrollmentStatus;
use App\Models\CatechesisClass;
use App\Models\CatechesisYear;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\PendingEnrollment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    public function __construct(
        private EnrollmentService $enrollmentService,
        private AuditLogger $auditLogger,
    ) {}

    public function promoteFromClosedYear(User $actor, CatechesisYear $year): void
    {
        $nextYear = $this->nextYear($year);

        $enrollments = Enrollment::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EnrollmentStatus::Completed)
            ->with(['catechumen', 'catechesisClass.level', 'deliberation'])
            ->orderBy('id')
            ->get();

        foreach ($enrollments as $enrollment) {
            $decision = $enrollment->deliberation?->decision_finale;
            $levelNumber = (int) $enrollment->catechesisClass->level->number;

            if ($decision === Decision::Admis && $levelNumber >= 5) {
                continue;
            }

            $targetLevelNumber = $decision === Decision::Admis ? $levelNumber + 1 : $levelNumber;
            $targetLevel = Level::query()->where('number', $targetLevelNumber)->first();

            if ($targetLevel === null) {
                continue;
            }

            $kind = $decision === Decision::Admis
                ? PendingEnrollmentKind::Promotion
                : PendingEnrollmentKind::Repeat;

            $this->enqueueOrEnroll($actor, $enrollment, $targetLevel, $kind, $nextYear);
        }
    }

    public function applyPendingForYear(User $actor, CatechesisYear $year): void
    {
        if ($year->isClosed()) {
            return;
        }

        $pending = PendingEnrollment::query()
            ->where('status', PendingEnrollmentStatus::Pending)
            ->where(function ($query) use ($year): void {
                $query->whereNull('target_year_id')
                    ->orWhere('target_year_id', $year->id);
            })
            ->with(['catechumen', 'targetLevel'])
            ->orderBy('id')
            ->get();

        foreach ($pending as $item) {
            if ($item->catechumen?->isArchived()) {
                continue;
            }

            $item->forceFill(['target_year_id' => $year->id])->save();
            $this->tryApply($actor, $item, $year);
        }
    }

    public function applyPendingForClass(User $actor, CatechesisClass $class): void
    {
        $class->loadMissing('year');
        $this->applyPendingForYear($actor, $class->year);
    }

    public function activateProvisionalForYear(User $actor, CatechesisYear $year): void
    {
        Enrollment::query()
            ->where('catechesis_year_id', $year->id)
            ->where('status', EnrollmentStatus::Provisional)
            ->with('catechesisClass')
            ->orderBy('id')
            ->each(function (Enrollment $enrollment) use ($actor): void {
                $frozen = $this->enrollmentService->frozenSettingsFor($enrollment->catechesisClass);

                $enrollment->forceFill([
                    'status' => EnrollmentStatus::Active,
                    ...$frozen,
                    'enrolled_at' => now(),
                ])->save();

                $this->auditLogger->log('enrollment.activated', $actor, $enrollment, 'Lancement de l\'année');
            });
    }

    private function enqueueOrEnroll(
        User $actor,
        Enrollment $source,
        Level $targetLevel,
        PendingEnrollmentKind $kind,
        ?CatechesisYear $nextYear,
    ): void {
        $pending = PendingEnrollment::query()->updateOrCreate(
            [
                'catechumen_id' => $source->catechumen_id,
                'source_year_id' => $source->catechesis_year_id,
            ],
            [
                'source_enrollment_id' => $source->id,
                'target_year_id' => $nextYear?->id,
                'target_level_id' => $targetLevel->id,
                'preferred_site_id' => $source->catechesisClass->site_id,
                'kind' => $kind,
                'status' => PendingEnrollmentStatus::Pending,
            ],
        );

        if ($nextYear !== null) {
            $this->tryApply($actor, $pending, $nextYear);
        }
    }

    private function tryApply(User $actor, PendingEnrollment $pending, CatechesisYear $year): void
    {
        $class = $this->destinationClass($year, $pending);

        if ($class === null) {
            return;
        }

        $already = Enrollment::query()
            ->where('catechumen_id', $pending->catechumen_id)
            ->where('catechesis_year_id', $year->id)
            ->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Provisional])
            ->exists();

        if ($already) {
            $pending->forceFill(['status' => PendingEnrollmentStatus::Applied])->save();

            return;
        }

        try {
            $enrollment = $this->createFollowUpEnrollment($class, $pending);
        } catch (ValidationException) {
            return;
        }

        $pending->forceFill([
            'status' => PendingEnrollmentStatus::Applied,
            'applied_enrollment_id' => $enrollment->id,
            'target_year_id' => $year->id,
        ])->save();

        $this->auditLogger->log('enrollment.promoted', $actor, $enrollment, $pending->kind->value, [
            'source_enrollment_id' => $pending->source_enrollment_id,
            'pending_enrollment_id' => $pending->id,
        ]);
    }

    private function createFollowUpEnrollment(CatechesisClass $class, PendingEnrollment $pending): Enrollment
    {
        $class->loadMissing('year');

        $status = $class->year->status === CatechesisYearStatus::Preparee
            ? EnrollmentStatus::Provisional
            : EnrollmentStatus::Active;

        if ($class->year->isClosed()) {
            throw ValidationException::withMessages([
                'catechesis_class_id' => ['Aucune inscription n\'est possible sur une année clôturée (RG-03).'],
            ]);
        }

        $frozen = $this->safeFrozenSettings($class);

        return Enrollment::query()->create([
            'catechumen_id' => $pending->catechumen_id,
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $class->catechesis_year_id,
            'status' => $status,
            ...$frozen,
            'enrolled_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function safeFrozenSettings(CatechesisClass $class): array
    {
        try {
            return $this->enrollmentService->frozenSettingsFor($class);
        } catch (ValidationException) {
            return [
                'frozen_min_average' => config('catechesis.defaults.min_average'),
                'frozen_min_attendance_rate' => config('catechesis.defaults.min_attendance_rate'),
                'frozen_session_weight' => config('catechesis.defaults.session_weight'),
                'frozen_mass_weight' => config('catechesis.defaults.mass_weight'),
                'frozen_default_coefficient' => config('catechesis.defaults.default_coefficient'),
                'frozen_excused_absence_rule' => $class->year->excused_absence_rule?->value ?? config('catechesis.defaults.excused_absence_rule'),
                'frozen_evaluation_absence_rule' => $class->year->evaluation_absence_rule?->value ?? config('catechesis.defaults.evaluation_absence_rule'),
            ];
        }
    }

    private function destinationClass(CatechesisYear $year, PendingEnrollment $pending): ?CatechesisClass
    {
        return CatechesisClass::query()
            ->where('catechesis_year_id', $year->id)
            ->where('level_id', $pending->target_level_id)
            ->where('site_id', $pending->preferred_site_id)
            ->orderBy('id')
            ->first()
            ?? CatechesisClass::query()
                ->where('catechesis_year_id', $year->id)
                ->where('level_id', $pending->target_level_id)
                ->orderBy('id')
                ->first();
    }

    private function nextYear(CatechesisYear $year): ?CatechesisYear
    {
        return CatechesisYear::query()
            ->where('id', '!=', $year->id)
            ->where('starts_on', '>', $year->starts_on)
            ->where('status', '!=', CatechesisYearStatus::Cloturee)
            ->orderBy('starts_on')
            ->orderBy('id')
            ->first();
    }
}
