<?php

namespace Database\Factories;

use App\Enums\GradeStatus;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Grade>
 */
class GradeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'evaluation_id' => Evaluation::factory(),
            'enrollment_id' => Enrollment::factory(),
            'score' => 12,
            'status' => GradeStatus::Graded,
        ];
    }

    public function absent(): static
    {
        return $this->state(fn (array $attributes) => [
            'score' => null,
            'status' => GradeStatus::Absent,
        ]);
    }
}
