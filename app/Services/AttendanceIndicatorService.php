<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\CatechesisSession;
use App\Models\Enrollment;
use App\Models\Mass;
use App\Models\User;
use Illuminate\Support\Collection;

class AttendanceIndicatorService
{
    public function __construct(private AccessScope $accessScope) {}

    /**
     * @return array<string, mixed>
     */
    public function indicators(User $user, ?int $yearId = null, ?int $classId = null, ?int $enrollmentId = null): array
    {
        $enrollments = $this->enrollments($user, $yearId, $classId, $enrollmentId);

        return [
            'data' => $enrollments->map(fn (Enrollment $enrollment) => $this->forEnrollment($enrollment))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function alerts(User $user, ?int $yearId = null, ?int $classId = null): array
    {
        $enrollments = $this->enrollments($user, $yearId, $classId, null);

        $alerts = $enrollments
            ->map(fn (Enrollment $enrollment) => $this->forEnrollment($enrollment))
            ->filter(fn (array $row) => $row['alert'] === true)
            ->values()
            ->all();

        return ['data' => $alerts];
    }

    /**
     * @return Collection<int, Enrollment>
     */
    private function enrollments(User $user, ?int $yearId, ?int $classId, ?int $enrollmentId): Collection
    {
        return $this->accessScope->constrainEnrollments(Enrollment::query(), $user)
            ->with(['catechumen', 'catechesisClass', 'year'])
            ->where('status', EnrollmentStatus::Active)
            ->when($yearId, fn ($query) => $query->where('catechesis_year_id', $yearId))
            ->when($classId, fn ($query) => $query->where('catechesis_class_id', $classId))
            ->when($enrollmentId, fn ($query) => $query->whereKey($enrollmentId))
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function forEnrollment(Enrollment $enrollment): array
    {
        $sessionIds = CatechesisSession::query()
            ->where('catechesis_class_id', $enrollment->catechesis_class_id)
            ->where('status', '!=', 'cancelled')
            ->pluck('id');

        $massIds = Mass::query()
            ->where('catechesis_year_id', $enrollment->catechesis_year_id)
            ->where('site_id', $enrollment->catechesisClass->site_id)
            ->pluck('id');

        $attendances = Attendance::query()
            ->where('enrollment_id', $enrollment->id)
            ->where(function ($query) use ($sessionIds, $massIds): void {
                $query->whereIn('catechesis_session_id', $sessionIds)
                    ->orWhereIn('mass_id', $massIds);
            })
            ->get();

        $present = $attendances->where('status', AttendanceStatus::Present)->count();
        $absent = $attendances->where('status', AttendanceStatus::Absent)->count();
        $excused = $attendances->where('status', AttendanceStatus::Excused)->count();
        $counted = $present + $absent;
        $rate = $counted === 0 ? null : round(($present / $counted) * 100, 2);
        $threshold = (float) $enrollment->frozen_min_attendance_rate;
        $consecutiveAbsences = $this->consecutiveAbsences($attendances);

        $alert = ($rate !== null && $rate < $threshold) || $consecutiveAbsences >= 3;

        return [
            'enrollment_id' => $enrollment->id,
            'catechumen_id' => $enrollment->catechumen_id,
            'catechumen_name' => trim(($enrollment->catechumen?->last_name ?? '').' '.($enrollment->catechumen?->first_names ?? '')),
            'catechesis_class_id' => $enrollment->catechesis_class_id,
            'sessions_planned' => $sessionIds->count(),
            'masses_planned' => $massIds->count(),
            'present_count' => $present,
            'absent_count' => $absent,
            'excused_count' => $excused,
            'attendance_rate' => $rate,
            'min_attendance_rate' => $threshold,
            'consecutive_absences' => $consecutiveAbsences,
            'alert' => $alert,
            'excused_rule' => 'excluded_from_rate',
        ];
    }

    /**
     * @param  Collection<int, Attendance>  $attendances
     */
    private function consecutiveAbsences(Collection $attendances): int
    {
        $ordered = $attendances->sortByDesc('id')->values();
        $count = 0;

        foreach ($ordered as $attendance) {
            if ($attendance->status === AttendanceStatus::Absent) {
                $count++;

                continue;
            }

            break;
        }

        return $count;
    }
}
