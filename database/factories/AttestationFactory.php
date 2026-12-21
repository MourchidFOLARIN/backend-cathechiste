<?php

namespace Database\Factories;

use App\Models\Attestation;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attestation>
 */
class AttestationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'catechumen_id' => fn (array $attributes) => Enrollment::query()->find($attributes['enrollment_id'])?->catechumen_id
                ?? Enrollment::factory()->create()->catechumen_id,
            'catechesis_year_id' => fn (array $attributes) => Enrollment::query()->find($attributes['enrollment_id'])?->catechesis_year_id
                ?? Enrollment::factory()->create()->catechesis_year_id,
            'number' => 'ATT-EXEMPLE-'.fake()->unique()->numerify('####'),
            'snapshot' => ['catechumen_name' => 'Exemple Factice'],
            'pdf_base64' => base64_encode('%PDF-1.4 exemple'),
            'generated_at' => now(),
        ];
    }
}
