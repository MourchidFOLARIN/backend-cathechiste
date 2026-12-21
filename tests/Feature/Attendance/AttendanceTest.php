<?php

namespace Tests\Feature\Attendance;

use App\Enums\CatechesisYearStatus;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\CatechesisSession;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\Mass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_catechist_records_session_attendance(): void
    {
        [$catechist, $enrollment, $session] = $this->assignedSessionContext();
        Sanctum::actingAs($catechist);

        $this->postJson('/api/attendances', [
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $session->id,
            'status' => 'present',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'present');

        $this->assertDatabaseHas('attendances', [
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $session->id,
            'status' => 'present',
        ]);
    }

    public function test_excused_absence_requires_reason(): void
    {
        [$catechist, $enrollment, $session] = $this->assignedSessionContext();
        Sanctum::actingAs($catechist);

        $this->postJson('/api/attendances', [
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $session->id,
            'status' => 'excused',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['justification_reason'])
            ->assertJsonPath('errors.justification_reason.0', 'Le motif est obligatoire pour une absence justifiée.');
    }

    public function test_mass_attendance_can_be_recorded(): void
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        $class = $this->makeClass($year, $site);
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        $enrollment = $this->enroll($class);
        $mass = Mass::factory()->create([
            'site_id' => $site->id,
            'catechesis_year_id' => $year->id,
        ]);
        Sanctum::actingAs($catechist);

        $this->postJson('/api/attendances', [
            'enrollment_id' => $enrollment->id,
            'mass_id' => $mass->id,
            'status' => 'absent',
        ])->assertCreated()
            ->assertJsonPath('data.mass_id', $mass->id);
    }

    public function test_update_after_initial_entry_requires_reason_and_is_audited(): void
    {
        [$catechist, $enrollment, $session] = $this->assignedSessionContext();
        $attendance = Attendance::factory()->create([
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $session->id,
            'status' => 'present',
        ]);
        Sanctum::actingAs($catechist);

        $this->patchJson("/api/attendances/{$attendance->id}", [
            'status' => 'absent',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->patchJson("/api/attendances/{$attendance->id}", [
            'status' => 'absent',
            'reason' => 'Erreur de saisie',
        ])->assertOk()
            ->assertJsonPath('data.status', 'absent');

        $this->assertTrue(
            AuditLog::query()->where('action', 'attendance.updated')->where('reason', 'Erreur de saisie')->exists()
        );
    }

    public function test_attendance_write_is_rejected_on_closed_year(): void
    {
        [$catechist, $enrollment, $session] = $this->assignedSessionContext();
        $enrollment->year->forceFill(['status' => CatechesisYearStatus::Cloturee])->save();
        Sanctum::actingAs($catechist);

        $this->postJson('/api/attendances', [
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $session->id,
            'status' => 'present',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['enrollment_id']);
    }

    public function test_catechumen_sees_only_own_attendances(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $session = CatechesisSession::factory()->create([
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $year->id,
        ]);
        $user = User::factory()->catechumene()->create();
        $own = $this->enroll($class, Catechumen::factory()->create(['user_id' => $user->id]));
        $other = $this->enroll($class);
        Attendance::factory()->create(['enrollment_id' => $own->id, 'catechesis_session_id' => $session->id]);
        Attendance::factory()->create(['enrollment_id' => $other->id, 'catechesis_session_id' => $session->id, 'status' => 'absent']);
        Sanctum::actingAs($user);

        $this->getJson('/api/attendances')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.enrollment_id', $own->id);
    }

    public function test_indicators_and_alerts_flag_low_attendance(): void
    {
        [$catechist, $enrollment, $session] = $this->assignedSessionContext();
        Attendance::factory()->absent()->create([
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $session->id,
        ]);
        Sanctum::actingAs($catechist);

        $this->getJson('/api/attendances/indicators?enrollment_id='.$enrollment->id)
            ->assertOk()
            ->assertJsonPath('data.0.attendance_rate', 0)
            ->assertJsonPath('data.0.alert', true);

        $this->getJson('/api/attendances/alerts')
            ->assertOk()
            ->assertJsonPath('data.0.enrollment_id', $enrollment->id);
    }

    public function test_admin_cannot_list_attendances(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/attendances')->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Enrollment, 2: CatechesisSession}
     */
    private function assignedSessionContext(): array
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        $enrollment = $this->enroll($class);
        $session = CatechesisSession::factory()->create([
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $year->id,
            'held_on' => now()->toDateString(),
        ]);

        return [$catechist, $enrollment, $session];
    }
}
