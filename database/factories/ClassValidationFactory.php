<?php

namespace Database\Factories;

use App\Models\CatechesisClass;
use App\Models\ClassValidation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassValidation>
 */
class ClassValidationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catechesis_class_id' => CatechesisClass::factory(),
            'catechesis_year_id' => fn (array $attributes) => CatechesisClass::query()->find($attributes['catechesis_class_id'])?->catechesis_year_id
                ?? CatechesisClass::factory()->create()->catechesis_year_id,
            'validated_by' => User::factory()->cure(),
            'validated_at' => now(),
        ];
    }
}
