<?php

namespace Database\Factories;

use App\Enums\AssignmentType;
use App\Models\Assignment;
use App\Models\CatechesisClass;
use App\Models\CatechesisYear;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => AssignmentType::Catechiste,
            'user_id' => User::factory()->catechiste(),
            'catechesis_year_id' => CatechesisYear::factory(),
            'catechesis_class_id' => CatechesisClass::factory(),
            'site_id' => null,
            'is_active' => true,
            'started_at' => now(),
        ];
    }

    public function responsable(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => AssignmentType::ResponsableLocal,
            'user_id' => User::factory()->responsableLocal(),
            'catechesis_class_id' => null,
            'site_id' => Site::factory(),
        ]);
    }
}
