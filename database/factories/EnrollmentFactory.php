<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\CatechesisClass;
use App\Models\Catechumen;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catechumen_id' => Catechumen::factory(),
            'catechesis_class_id' => CatechesisClass::factory(),
            'catechesis_year_id' => fn (array $attributes) => CatechesisClass::query()->find($attributes['catechesis_class_id'])?->catechesis_year_id
                ?? CatechesisClass::factory()->create()->catechesis_year_id,
            'status' => EnrollmentStatus::Active,
            'frozen_min_average' => 10,
            'frozen_min_attendance_rate' => 75,
            'frozen_session_weight' => 50,
            'frozen_mass_weight' => 50,
            'frozen_default_coefficient' => 1,
            'frozen_excused_absence_rule' => 'excluded',
            'frozen_evaluation_absence_rule' => 'excluded',
            'enrolled_at' => now(),
        ];
    }
}
