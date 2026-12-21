<?php

namespace Database\Factories;

use App\Models\CatechesisYear;
use App\Models\Mass;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mass>
 */
class MassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'site_id' => Site::factory(),
            'catechesis_year_id' => CatechesisYear::factory(),
            'held_on' => now()->toDateString(),
            'label' => 'Messe du dimanche',
        ];
    }
}
