<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\Decision;
use App\Enums\EvaluationAbsenceRule;
use App\Enums\ExcusedAbsenceRule;
use App\Enums\GradeStatus;

class ResultCalculator
{
    /**
     * @param  list<array{evaluation_id?: int, title?: string, score: float|null, max_score: float, coefficient: float, status: string}>  $grades
     * @param  list<array{kind: string, status: string}>  $attendances
     * @param  array{min_average: float, min_attendance_rate: float, session_weight: float, mass_weight: float, excused_absence_rule: string, evaluation_absence_rule: string}  $rules
     * @return array<string, mixed>
     */
    public function calculate(array $grades, array $attendances, array $rules): array
    {
        $averageDetail = $this->weightedAverage($grades, EvaluationAbsenceRule::from($rules['evaluation_absence_rule']));
        $attendanceDetail = $this->attendanceRate(
            $attendances,
            (float) $rules['session_weight'],
            (float) $rules['mass_weight'],
            ExcusedAbsenceRule::from($rules['excused_absence_rule']),
        );

        $average = $averageDetail['weighted_average'];
        $rate = $attendanceDetail['attendance_rate'];
        $minAverage = (float) $rules['min_average'];
        $minRate = (float) $rules['min_attendance_rate'];

        $admitted = $average !== null
            && $rate !== null
            && $average >= $minAverage
            && $rate >= $minRate;

        return [
            'weighted_average' => $average,
            'attendance_rate' => $rate,
            'session_rate' => $attendanceDetail['session_rate'],
            'mass_rate' => $attendanceDetail['mass_rate'],
            'decision_automatique' => $admitted ? Decision::Admis->value : Decision::Refuse->value,
            'detail' => [
                'formula_average' => 'Σ(note_sur_20 × coefficient) / Σ(coefficients des évaluations comptabilisées)',
                'formula_attendance' => 'taux = (taux_séances × poids_séances + taux_messes × poids_messes) / (poids_séances + poids_messes)',
                'min_average' => $minAverage,
                'min_attendance_rate' => $minRate,
                'session_weight' => (float) $rules['session_weight'],
                'mass_weight' => (float) $rules['mass_weight'],
                'excused_absence_rule' => $rules['excused_absence_rule'],
                'evaluation_absence_rule' => $rules['evaluation_absence_rule'],
                'average' => $averageDetail,
                'attendance' => $attendanceDetail,
                'thresholds_met' => [
                    'average' => $average !== null && $average >= $minAverage,
                    'attendance' => $rate !== null && $rate >= $minRate,
                ],
            ],
        ];
    }

    /**
     * @param  list<array{evaluation_id?: int, title?: string, score: float|null, max_score: float, coefficient: float, status: string}>  $grades
     * @return array<string, mixed>
     */
    private function weightedAverage(array $grades, EvaluationAbsenceRule $absenceRule): array
    {
        $weightedSum = 0.0;
        $coefficientSum = 0.0;
        $items = [];

        foreach ($grades as $grade) {
            $status = GradeStatus::from($grade['status']);
            $coefficient = (float) $grade['coefficient'];
            $maxScore = (float) $grade['max_score'] > 0 ? (float) $grade['max_score'] : 20.0;
            $normalized = null;
            $counted = false;

            if ($status === GradeStatus::Graded && $grade['score'] !== null) {
                $normalized = round(((float) $grade['score'] / $maxScore) * 20, 4);
                $counted = true;
            } elseif ($status === GradeStatus::Absent && $absenceRule === EvaluationAbsenceRule::Zero) {
                $normalized = 0.0;
                $counted = true;
            }

            if ($counted) {
                $weightedSum += $normalized * $coefficient;
                $coefficientSum += $coefficient;
            }

            $items[] = [
                'evaluation_id' => $grade['evaluation_id'] ?? null,
                'title' => $grade['title'] ?? null,
                'status' => $status->value,
                'score' => $grade['score'],
                'max_score' => $maxScore,
                'normalized_score' => $normalized,
                'coefficient' => $coefficient,
                'counted' => $counted,
            ];
        }

        $average = $coefficientSum === 0.0 ? null : round($weightedSum / $coefficientSum, 2);

        return [
            'weighted_average' => $average,
            'weighted_sum' => round($weightedSum, 4),
            'coefficient_sum' => round($coefficientSum, 4),
            'items' => $items,
        ];
    }

    /**
     * @param  list<array{kind: string, status: string}>  $attendances
     * @return array<string, mixed>
     */
    private function attendanceRate(
        array $attendances,
        float $sessionWeight,
        float $massWeight,
        ExcusedAbsenceRule $excusedRule,
    ): array {
        $sessions = $this->categoryRate($attendances, 'session', $excusedRule);
        $masses = $this->categoryRate($attendances, 'mass', $excusedRule);

        $parts = [];

        if ($sessions['counted'] > 0) {
            $parts[] = ['rate' => $sessions['rate'], 'weight' => $sessionWeight];
        }

        if ($masses['counted'] > 0) {
            $parts[] = ['rate' => $masses['rate'], 'weight' => $massWeight];
        }

        $weightSum = array_sum(array_column($parts, 'weight'));
        $rate = null;

        if ($parts !== [] && $weightSum > 0) {
            $weighted = 0.0;

            foreach ($parts as $part) {
                $weighted += $part['rate'] * $part['weight'];
            }

            $rate = round($weighted / $weightSum, 2);
        } elseif ($parts !== []) {
            $rate = round(array_sum(array_column($parts, 'rate')) / count($parts), 2);
        }

        return [
            'attendance_rate' => $rate,
            'session_rate' => $sessions['rate'],
            'mass_rate' => $masses['rate'],
            'sessions' => $sessions,
            'masses' => $masses,
        ];
    }

    /**
     * @param  list<array{kind: string, status: string}>  $attendances
     * @return array{present: int, absent: int, excused: int, counted: int, rate: float|null}
     */
    private function categoryRate(array $attendances, string $kind, ExcusedAbsenceRule $excusedRule): array
    {
        $present = 0;
        $absent = 0;
        $excused = 0;

        foreach ($attendances as $attendance) {
            if ($attendance['kind'] !== $kind) {
                continue;
            }

            $status = AttendanceStatus::from($attendance['status']);

            if ($status === AttendanceStatus::Present) {
                $present++;
            } elseif ($status === AttendanceStatus::Absent) {
                $absent++;
            } else {
                $excused++;

                if ($excusedRule === ExcusedAbsenceRule::Present) {
                    $present++;
                } elseif ($excusedRule === ExcusedAbsenceRule::Absent) {
                    $absent++;
                }
            }
        }

        $counted = $present + $absent;
        $rate = $counted === 0 ? null : round(($present / $counted) * 100, 2);

        return [
            'present' => $present,
            'absent' => $absent,
            'excused' => $excused,
            'counted' => $counted,
            'rate' => $rate,
        ];
    }
}
