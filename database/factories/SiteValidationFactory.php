<?php

namespace Database\Factories;

use App\Models\CatechesisYear;
use App\Models\Site;
use App\Models\SiteValidation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteValidation>
 */
class SiteValidationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catechesis_year_id' => CatechesisYear::factory(),
            'site_id' => Site::factory(),
            'validated_by' => User::factory()->cure(),
            'validated_at' => now(),
        ];
    }
}
