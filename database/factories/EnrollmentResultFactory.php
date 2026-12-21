<?php

namespace Database\Factories;

use App\Enums\Decision;
use App\Models\Enrollment;
use App\Models\EnrollmentResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnrollmentResult>
 */
class EnrollmentResultFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'catechesis_year_id' => fn (array $attributes) => Enrollment::query()->find($attributes['enrollment_id'])?->catechesis_year_id
                ?? Enrollment::factory()->create()->catechesis_year_id,
            'weighted_average' => 12,
            'attendance_rate' => 80,
            'session_rate' => 80,
            'mass_rate' => 80,
            'decision_automatique' => Decision::Admis,
            'detail' => [],
            'is_official' => false,
            'calculated_at' => now(),
        ];
    }
}
