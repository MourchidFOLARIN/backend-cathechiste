<?php

namespace Database\Factories;

use App\Enums\SiteType;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city(),
            'type' => SiteType::Station,
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }

    public function paroisse(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => SiteType::Paroisse,
        ]);
    }

    public function station(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => SiteType::Station,
        ]);
    }
}
