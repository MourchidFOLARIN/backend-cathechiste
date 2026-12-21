<?php

namespace Database\Factories;

use App\Models\CatechesisClass;
use App\Models\CatechesisYear;
use App\Models\Level;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatechesisClass>
 */
class CatechesisClassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catechesis_year_id' => CatechesisYear::factory(),
            'site_id' => Site::factory(),
            'level_id' => Level::factory(),
            'name' => 'Classe '.fake()->unique()->numerify('##'),
        ];
    }
}
