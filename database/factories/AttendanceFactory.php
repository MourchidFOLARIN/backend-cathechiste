<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\CatechesisSession;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'catechesis_session_id' => CatechesisSession::factory(),
            'mass_id' => null,
            'status' => AttendanceStatus::Present,
            'justification_reason' => null,
        ];
    }

    public function absent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AttendanceStatus::Absent,
            'justification_reason' => null,
        ]);
    }

    public function excused(string $reason = 'Maladie'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AttendanceStatus::Excused,
            'justification_reason' => $reason,
        ]);
    }
}
