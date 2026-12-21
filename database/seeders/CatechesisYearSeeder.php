<?php

namespace Database\Seeders;

use App\Enums\CatechesisYearStatus;
use App\Models\CatechesisYear;
use App\Models\Level;
use App\Models\YearLevelSetting;
use Illuminate\Database\Seeder;

class CatechesisYearSeeder extends Seeder
{
    public function run(): void
    {
        $year = CatechesisYear::query()->updateOrCreate(
            ['name' => '2026-2027'],
            [
                'starts_on' => '2026-09-01',
                'ends_on' => '2027-06-30',
                'status' => CatechesisYearStatus::Preparee,
            ],
        );

        foreach (Level::query()->orderBy('number')->get() as $level) {
            YearLevelSetting::query()->updateOrCreate(
                [
                    'catechesis_year_id' => $year->id,
                    'level_id' => $level->id,
                ],
                [
                    'min_average' => 10,
                    'min_attendance_rate' => 75,
                    'session_weight' => 50,
                    'mass_weight' => 50,
                    'default_coefficient' => 1,
                ],
            );
        }
    }
}
