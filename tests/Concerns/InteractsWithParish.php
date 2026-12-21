<?php

namespace Tests\Concerns;

use App\Enums\AssignmentType;
use App\Enums\CatechesisYearStatus;
use App\Models\Assignment;
use App\Models\CatechesisClass;
use App\Models\CatechesisYear;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\Site;
use App\Models\User;
use App\Models\YearLevelSetting;
use Database\Seeders\LevelSeeder;

trait InteractsWithParish
{
    protected function seedLevels(): void
    {
        $this->seed(LevelSeeder::class);
    }

    protected function parishSite(): Site
    {
        return Site::factory()->paroisse()->create(['name' => 'Paroisse']);
    }

    protected function stationSite(string $name = 'Station Saint-Joseph'): Site
    {
        return Site::factory()->station()->create(['name' => $name]);
    }

    protected function preparedYear(): CatechesisYear
    {
        $this->seedLevels();

        $year = CatechesisYear::factory()->create();

        foreach (Level::query()->get() as $level) {
            YearLevelSetting::factory()->create([
                'catechesis_year_id' => $year->id,
                'level_id' => $level->id,
            ]);
        }

        return $year->fresh('levelSettings');
    }

    protected function openYear(): CatechesisYear
    {
        $year = $this->preparedYear();
        $year->forceFill([
            'status' => CatechesisYearStatus::Ouverte,
            'settings_frozen_at' => now(),
            'opened_at' => now(),
        ])->save();

        return $year->fresh('levelSettings');
    }

    protected function makeClass(CatechesisYear $year, Site $site, int $levelNumber = 1, string $name = 'Niveau 1 A'): CatechesisClass
    {
        $level = Level::query()->where('number', $levelNumber)->firstOrFail();

        return CatechesisClass::factory()->create([
            'catechesis_year_id' => $year->id,
            'site_id' => $site->id,
            'level_id' => $level->id,
            'name' => $name,
        ]);
    }

    protected function assignCatechist(User $catechist, CatechesisClass $class): Assignment
    {
        return Assignment::factory()->create([
            'type' => AssignmentType::Catechiste,
            'user_id' => $catechist->id,
            'catechesis_year_id' => $class->catechesis_year_id,
            'catechesis_class_id' => $class->id,
            'site_id' => $class->site_id,
            'is_active' => true,
            'started_at' => now(),
        ]);
    }

    protected function assignResponsable(User $responsable, Site $site, CatechesisYear $year): Assignment
    {
        return Assignment::factory()->create([
            'type' => AssignmentType::ResponsableLocal,
            'user_id' => $responsable->id,
            'catechesis_year_id' => $year->id,
            'catechesis_class_id' => null,
            'site_id' => $site->id,
            'is_active' => true,
            'started_at' => now(),
        ]);
    }

    protected function enroll(CatechesisClass $class, ?Catechumen $catechumen = null): Enrollment
    {
        $catechumen ??= Catechumen::factory()->create();

        return Enrollment::factory()->create([
            'catechumen_id' => $catechumen->id,
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $class->catechesis_year_id,
        ]);
    }
}
