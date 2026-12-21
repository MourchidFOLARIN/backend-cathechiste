<?php

namespace Database\Factories;

use App\Enums\PendingEnrollmentKind;
use App\Enums\PendingEnrollmentStatus;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\PendingEnrollment;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PendingEnrollment>
 */
class PendingEnrollmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catechumen_id' => Catechumen::factory(),
            'source_enrollment_id' => Enrollment::factory(),
            'source_year_id' => fn (array $attributes) => Enrollment::query()->find($attributes['source_enrollment_id'])?->catechesis_year_id
                ?? Enrollment::factory()->create()->catechesis_year_id,
            'target_year_id' => null,
            'target_level_id' => Level::factory(),
            'preferred_site_id' => Site::factory(),
            'kind' => PendingEnrollmentKind::Promotion,
            'status' => PendingEnrollmentStatus::Pending,
        ];
    }
}
