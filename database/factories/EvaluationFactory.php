<?php

namespace Database\Factories;

use App\Enums\EvaluationStatus;
use App\Models\CatechesisYear;
use App\Models\Evaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evaluation>
 */
class EvaluationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catechesis_year_id' => CatechesisYear::factory(),
            'title' => 'Devoir '.fake()->unique()->numerify('##'),
            'held_on' => now()->addWeek()->toDateString(),
            'max_score' => 20,
            'coefficient' => 1,
            'status' => EvaluationStatus::Planned,
        ];
    }
}
