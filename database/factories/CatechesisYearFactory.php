<?php

namespace Database\Factories;

use App\Enums\CatechesisYearStatus;
use App\Models\CatechesisYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatechesisYear>
 */
class CatechesisYearFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startYear = fake()->unique()->numberBetween(2020, 2040);

        return [
            'name' => $startYear.'-'.($startYear + 1),
            'starts_on' => $startYear.'-09-01',
            'ends_on' => ($startYear + 1).'-06-30',
            'status' => CatechesisYearStatus::Preparee,
            'excused_absence_rule' => 'excluded',
            'evaluation_absence_rule' => 'excluded',
        ];
    }

    public function ouverte(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CatechesisYearStatus::Ouverte,
            'settings_frozen_at' => now(),
            'opened_at' => now(),
        ]);
    }

    public function enDeliberation(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CatechesisYearStatus::EnDeliberation,
            'settings_frozen_at' => now(),
            'opened_at' => now(),
            'deliberation_opened_at' => now(),
        ]);
    }

    public function cloturee(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CatechesisYearStatus::Cloturee,
            'settings_frozen_at' => now(),
            'opened_at' => now(),
        ]);
    }
}
