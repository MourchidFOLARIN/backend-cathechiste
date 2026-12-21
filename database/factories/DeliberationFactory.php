<?php

namespace Database\Factories;

use App\Enums\Decision;
use App\Models\Deliberation;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deliberation>
 */
class DeliberationFactory extends Factory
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
            'catechesis_class_id' => fn (array $attributes) => Enrollment::query()->find($attributes['enrollment_id'])?->catechesis_class_id
                ?? Enrollment::factory()->create()->catechesis_class_id,
            'decision_automatique' => Decision::Admis,
        ];
    }
}
