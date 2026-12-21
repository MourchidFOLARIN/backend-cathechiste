<?php

namespace Tests\Unit\Services;

use App\Services\ResultCalculator;
use PHPUnit\Framework\TestCase;

class ResultCalculatorTest extends TestCase
{
    public function test_weighted_average_uses_coefficients_and_admits_when_thresholds_are_met(): void
    {
        $result = (new ResultCalculator)->calculate(
            [
                ['score' => 12, 'max_score' => 20, 'coefficient' => 1, 'status' => 'graded'],
                ['score' => 16, 'max_score' => 20, 'coefficient' => 2, 'status' => 'graded'],
            ],
            [
                ['kind' => 'session', 'status' => 'present'],
                ['kind' => 'session', 'status' => 'present'],
                ['kind' => 'session', 'status' => 'present'],
                ['kind' => 'session', 'status' => 'absent'],
                ['kind' => 'mass', 'status' => 'present'],
                ['kind' => 'mass', 'status' => 'present'],
                ['kind' => 'mass', 'status' => 'present'],
                ['kind' => 'mass', 'status' => 'absent'],
            ],
            $this->rules(),
        );

        $this->assertSame(14.67, $result['weighted_average']);
        $this->assertSame(75.0, $result['attendance_rate']);
        $this->assertSame('admis', $result['decision_automatique']);
    }

    public function test_refuses_when_frozen_average_threshold_is_not_met(): void
    {
        $result = (new ResultCalculator)->calculate(
            [
                ['score' => 9, 'max_score' => 20, 'coefficient' => 1, 'status' => 'graded'],
            ],
            [
                ['kind' => 'session', 'status' => 'present'],
            ],
            $this->rules(minAverage: 10),
        );

        $this->assertSame(9.0, $result['weighted_average']);
        $this->assertSame('refuse', $result['decision_automatique']);
    }

    public function test_excused_absence_is_excluded_from_rate_by_default(): void
    {
        $result = (new ResultCalculator)->calculate(
            [
                ['score' => 12, 'max_score' => 20, 'coefficient' => 1, 'status' => 'graded'],
            ],
            [
                ['kind' => 'session', 'status' => 'present'],
                ['kind' => 'session', 'status' => 'excused'],
                ['kind' => 'session', 'status' => 'absent'],
            ],
            $this->rules(),
        );

        $this->assertSame(50.0, $result['session_rate']);
        $this->assertSame('refuse', $result['decision_automatique']);
    }

    public function test_evaluation_absence_can_count_as_zero(): void
    {
        $result = (new ResultCalculator)->calculate(
            [
                ['score' => 10, 'max_score' => 20, 'coefficient' => 1, 'status' => 'graded'],
                ['score' => null, 'max_score' => 20, 'coefficient' => 1, 'status' => 'absent'],
            ],
            [
                ['kind' => 'session', 'status' => 'present'],
            ],
            $this->rules(evaluationAbsenceRule: 'zero'),
        );

        $this->assertSame(5.0, $result['weighted_average']);
        $this->assertSame('refuse', $result['decision_automatique']);
    }

    public function test_evaluation_absence_is_excluded_from_average_by_default(): void
    {
        $result = (new ResultCalculator)->calculate(
            [
                ['score' => 10, 'max_score' => 20, 'coefficient' => 1, 'status' => 'graded'],
                ['score' => null, 'max_score' => 20, 'coefficient' => 1, 'status' => 'absent'],
            ],
            [
                ['kind' => 'session', 'status' => 'present'],
            ],
            $this->rules(),
        );

        $this->assertSame(10.0, $result['weighted_average']);
        $this->assertSame('admis', $result['decision_automatique']);
    }

    /**
     * @return array{min_average: float, min_attendance_rate: float, session_weight: float, mass_weight: float, excused_absence_rule: string, evaluation_absence_rule: string}
     */
    private function rules(float $minAverage = 10, string $evaluationAbsenceRule = 'excluded'): array
    {
        return [
            'min_average' => $minAverage,
            'min_attendance_rate' => 75,
            'session_weight' => 50,
            'mass_weight' => 50,
            'excused_absence_rule' => 'excluded',
            'evaluation_absence_rule' => $evaluationAbsenceRule,
        ];
    }
}
