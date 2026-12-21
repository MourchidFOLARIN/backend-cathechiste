<?php

namespace App\Services;

use App\Enums\CatechesisYearStatus;
use App\Enums\EnrollmentStatus;
use App\Models\CatechesisClass;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\User;
use App\Models\YearLevelSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function enroll(
        User $actor,
        Catechumen $catechumen,
        CatechesisClass $class,
        ?string $reason = null,
    ): Enrollment {
        $this->assertYearAllowsEnrollment($class);

        $existing = Enrollment::query()
            ->where('catechumen_id', $catechumen->id)
            ->where('catechesis_year_id', $class->catechesis_year_id)
            ->where('status', EnrollmentStatus::Active)
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'catechumen_id' => ['Ce catéchumène a déjà une inscription active pour cette année (RG-01).'],
            ]);
        }

        $frozen = $this->frozenSettingsFor($class);

        $enrollment = Enrollment::query()->create([
            'catechumen_id' => $catechumen->id,
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $class->catechesis_year_id,
            'status' => EnrollmentStatus::Active,
            ...$frozen,
            'enrolled_at' => now(),
        ]);

        $this->auditLogger->log('enrollment.created', $actor, $enrollment, $reason);

        return $enrollment->load(['catechumen.user', 'catechesisClass.site', 'catechesisClass.level', 'year']);
    }

    public function transfer(
        User $actor,
        Enrollment $enrollment,
        CatechesisClass $destination,
        string $reason,
    ): Enrollment {
        if ($enrollment->status !== EnrollmentStatus::Active) {
            throw ValidationException::withMessages([
                'enrollment' => ['Seule une inscription active peut être transférée.'],
            ]);
        }

        if ($destination->catechesis_year_id !== $enrollment->catechesis_year_id) {
            throw ValidationException::withMessages([
                'catechesis_class_id' => ['Le transfert doit rester dans la même année de catéchèse.'],
            ]);
        }

        if ($destination->id === $enrollment->catechesis_class_id) {
            throw ValidationException::withMessages([
                'catechesis_class_id' => ['La classe de destination doit être différente de la classe actuelle.'],
            ]);
        }

        $this->assertYearAllowsEnrollment($destination);

        return DB::transaction(function () use ($actor, $enrollment, $destination, $reason) {
            $enrollment->forceFill([
                'status' => EnrollmentStatus::Transferred,
                'ended_at' => now(),
                'transfer_reason' => $reason,
            ])->save();

            $frozen = $this->frozenSettingsFor($destination);

            $newEnrollment = Enrollment::query()->create([
                'catechumen_id' => $enrollment->catechumen_id,
                'catechesis_class_id' => $destination->id,
                'catechesis_year_id' => $destination->catechesis_year_id,
                'status' => EnrollmentStatus::Active,
                ...$frozen,
                'enrolled_at' => now(),
                'transferred_from_enrollment_id' => $enrollment->id,
                'transfer_reason' => $reason,
            ]);

            $this->auditLogger->log('enrollment.transferred', $actor, $newEnrollment, $reason, [
                'from_enrollment_id' => $enrollment->id,
                'from_class_id' => $enrollment->catechesis_class_id,
                'to_class_id' => $destination->id,
            ]);

            return $newEnrollment->load(['catechumen.user', 'catechesisClass.site', 'catechesisClass.level', 'year', 'transferredFrom']);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function frozenSettingsFor(CatechesisClass $class): array
    {
        $setting = YearLevelSetting::query()
            ->where('catechesis_year_id', $class->catechesis_year_id)
            ->where('level_id', $class->level_id)
            ->first();

        if ($setting === null) {
            throw ValidationException::withMessages([
                'catechesis_class_id' => ['Aucun seuil n\'est configuré pour le niveau de cette classe.'],
            ]);
        }

        $class->loadMissing('year');

        return [
            'frozen_min_average' => $setting->min_average,
            'frozen_min_attendance_rate' => $setting->min_attendance_rate,
            'frozen_session_weight' => $setting->session_weight,
            'frozen_mass_weight' => $setting->mass_weight,
            'frozen_default_coefficient' => $setting->default_coefficient,
            'frozen_excused_absence_rule' => $class->year->excused_absence_rule?->value ?? config('catechesis.defaults.excused_absence_rule'),
            'frozen_evaluation_absence_rule' => $class->year->evaluation_absence_rule?->value ?? config('catechesis.defaults.evaluation_absence_rule'),
        ];
    }

    private function assertYearAllowsEnrollment(CatechesisClass $class): void
    {
        $class->loadMissing('year');

        if ($class->year->status === CatechesisYearStatus::Cloturee) {
            throw ValidationException::withMessages([
                'catechesis_class_id' => ['Aucune inscription n\'est possible sur une année clôturée (RG-03).'],
            ]);
        }

        if ($class->year->status !== CatechesisYearStatus::Ouverte) {
            throw ValidationException::withMessages([
                'catechesis_class_id' => ['Les inscriptions ne sont possibles que lorsque l\'année est ouverte.'],
            ]);
        }
    }
}
