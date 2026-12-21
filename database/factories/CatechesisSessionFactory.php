<?php

namespace Database\Factories;

use App\Enums\SessionStatus;
use App\Models\CatechesisClass;
use App\Models\CatechesisSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatechesisSession>
 */
class CatechesisSessionFactory extends Factory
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
            'held_on' => now()->toDateString(),
            'theme' => fake()->sentence(3),
            'status' => SessionStatus::Held,
        ];
    }
}
