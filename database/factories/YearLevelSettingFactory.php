<?php

namespace Database\Factories;

use App\Models\CatechesisYear;
use App\Models\Level;
use App\Models\YearLevelSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<YearLevelSetting>
 */
class YearLevelSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catechesis_year_id' => CatechesisYear::factory(),
            'level_id' => Level::factory(),
            'min_average' => 10,
            'min_attendance_rate' => 75,
            'session_weight' => 50,
            'mass_weight' => 50,
            'default_coefficient' => 1,
        ];
    }
}
