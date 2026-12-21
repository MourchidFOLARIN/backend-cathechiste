<?php

namespace App\Services;

use App\Enums\CatechesisYearStatus;
use App\Models\CatechesisYear;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\User;
use App\Models\YearLevelSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class YearLifecycleService
{
    public function __construct(
        private AuditLogger $auditLogger,
        private PromotionService $promotionService,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>|null  $settings
     */
    public function create(User $actor, array $attributes, ?array $settings = null, ?string $reason = null): CatechesisYear
    {
        return DB::transaction(function () use ($actor, $attributes, $settings, $reason) {
            $year = CatechesisYear::query()->create([
                ...$attributes,
                'status' => CatechesisYearStatus::Preparee,
            ]);

            $this->syncSettings($year, $settings ?? $this->proposedSettings($year));
            $this->syncCalculationRules($year, $attributes);

            $this->promotionService->applyPendingForYear($actor, $year);

            $this->auditLogger->log('year.created', $actor, $year, $reason);

            return $year->load('levelSettings.level');
        });
    }

    /**
     * @param  list<array<string, mixed>>  $settings
     */
    public function updateSettings(User $actor, CatechesisYear $year, array $settings, ?string $reason = null): CatechesisYear
    {
        if ($year->settingsAreFrozen()) {
            throw ValidationException::withMessages([
                'settings' => ['Les seuils et coefficients sont figés pour cette année (RG-02).'],
            ]);
        }

        return DB::transaction(function () use ($actor, $year, $settings, $reason) {
            $this->syncSettings($year, $settings);

            $this->auditLogger->log('year.settings_updated', $actor, $year, $reason);

            return $year->fresh('levelSettings.level');
        });
    }

    public function launch(User $actor, CatechesisYear $year, ?string $reason = null): CatechesisYear
    {
        if ($year->status !== CatechesisYearStatus::Preparee) {
            throw ValidationException::withMessages([
                'status' => ['Seule une année préparée peut être lancée.'],
            ]);
        }

        $levelCount = Level::query()->count();
        $settingsCount = $year->levelSettings()->count();

        if ($levelCount === 0 || $settingsCount !== $levelCount) {
            throw ValidationException::withMessages([
                'settings' => ['Les seuils et coefficients doivent être définis pour chaque niveau avant le lancement.'],
            ]);
        }

        return DB::transaction(function () use ($actor, $year, $reason) {
            $year->forceFill([
                'status' => CatechesisYearStatus::Ouverte,
                'settings_frozen_at' => now(),
                'opened_at' => now(),
                'opened_by' => $actor->id,
            ])->save();

            $this->freezeEnrollmentSettings($year);
            $this->promotionService->applyPendingForYear($actor, $year);
            $this->promotionService->activateProvisionalForYear($actor, $year);
            $this->freezeEnrollmentSettings($year);

            $this->auditLogger->log('year.launched', $actor, $year, $reason);

            return $year->fresh(['levelSettings.level', 'opener']);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function proposedSettings(?CatechesisYear $year = null): array
    {
        $previous = CatechesisYear::query()
            ->when($year, fn ($query) => $query->where('id', '!=', $year->id))
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->first();

        $levels = Level::query()->orderBy('number')->get();

        return $levels->map(function (Level $level) use ($previous) {
            $previousSetting = $previous?->levelSettings()->where('level_id', $level->id)->first();

            return [
                'level_id' => $level->id,
                'min_average' => $previousSetting?->min_average ?? 10,
                'min_attendance_rate' => $previousSetting?->min_attendance_rate ?? 75,
                'session_weight' => $previousSetting?->session_weight ?? 50,
                'mass_weight' => $previousSetting?->mass_weight ?? 50,
                'default_coefficient' => $previousSetting?->default_coefficient ?? 1,
            ];
        })->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateCalculationRules(User $actor, CatechesisYear $year, array $attributes, ?string $reason = null): CatechesisYear
    {
        if ($year->settingsAreFrozen()) {
            throw ValidationException::withMessages([
                'settings' => ['Les règles de calcul sont figées pour cette année (RG-02).'],
            ]);
        }

        $this->syncCalculationRules($year, $attributes);
        $this->auditLogger->log('year.calculation_rules_updated', $actor, $year, $reason);

        return $year->fresh('levelSettings.level');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function syncCalculationRules(CatechesisYear $year, array $attributes): void
    {
        $year->forceFill([
            'excused_absence_rule' => $attributes['excused_absence_rule'] ?? $year->excused_absence_rule ?? config('catechesis.defaults.excused_absence_rule'),
            'evaluation_absence_rule' => $attributes['evaluation_absence_rule'] ?? $year->evaluation_absence_rule ?? config('catechesis.defaults.evaluation_absence_rule'),
        ])->save();
    }

    /**
     * @param  list<array<string, mixed>>  $settings
     */
    private function syncSettings(CatechesisYear $year, array $settings): void
    {
        foreach ($settings as $setting) {
            YearLevelSetting::query()->updateOrCreate(
                [
                    'catechesis_year_id' => $year->id,
                    'level_id' => $setting['level_id'],
                ],
                [
                    'min_average' => $setting['min_average'],
                    'min_attendance_rate' => $setting['min_attendance_rate'],
                    'session_weight' => $setting['session_weight'],
                    'mass_weight' => $setting['mass_weight'],
                    'default_coefficient' => $setting['default_coefficient'],
                ],
            );
        }
    }

    private function freezeEnrollmentSettings(CatechesisYear $year): void
    {
        $settingsByLevel = $year->levelSettings()->get()->keyBy('level_id');

        Enrollment::query()
            ->where('catechesis_year_id', $year->id)
            ->with('catechesisClass')
            ->each(function (Enrollment $enrollment) use ($settingsByLevel): void {
                $setting = $settingsByLevel->get($enrollment->catechesisClass->level_id);

                if ($setting === null) {
                    return;
                }

                $enrollment->forceFill([
                    'frozen_min_average' => $setting->min_average,
                    'frozen_min_attendance_rate' => $setting->min_attendance_rate,
                    'frozen_session_weight' => $setting->session_weight,
                    'frozen_mass_weight' => $setting->mass_weight,
                    'frozen_default_coefficient' => $setting->default_coefficient,
                    'frozen_excused_absence_rule' => $year->excused_absence_rule?->value ?? config('catechesis.defaults.excused_absence_rule'),
                    'frozen_evaluation_absence_rule' => $year->evaluation_absence_rule?->value ?? config('catechesis.defaults.evaluation_absence_rule'),
                ])->save();
            });
    }
}
