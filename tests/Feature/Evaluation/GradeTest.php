<?php

namespace Tests\Feature\Evaluation;

use App\Enums\CatechesisYearStatus;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class GradeTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_catechist_records_grade_for_own_class(): void
    {
        [$catechist, $enrollment, $evaluation] = $this->gradeContext();
        Sanctum::actingAs($catechist);

        $this->postJson('/api/grades', [
            'evaluation_id' => $evaluation->id,
            'enrollment_id' => $enrollment->id,
            'score' => 14.5,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'graded');

        $this->assertDatabaseHas('grades', [
            'evaluation_id' => $evaluation->id,
            'enrollment_id' => $enrollment->id,
            'status' => 'graded',
        ]);
    }

    public function test_absence_from_evaluation_is_stored_without_score(): void
    {
        [$catechist, $enrollment, $evaluation] = $this->gradeContext();
        Sanctum::actingAs($catechist);

        $this->postJson('/api/grades', [
            'evaluation_id' => $evaluation->id,
            'enrollment_id' => $enrollment->id,
            'status' => 'absent',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'absent')
            ->assertJsonPath('data.score', null);
    }

    public function test_grade_update_requires_reason_and_is_audited(): void
    {
        [$catechist, $enrollment, $evaluation] = $this->gradeContext();
        $grade = Grade::factory()->create([
            'evaluation_id' => $evaluation->id,
            'enrollment_id' => $enrollment->id,
            'score' => 10,
        ]);
        Sanctum::actingAs($catechist);

        $this->patchJson("/api/grades/{$grade->id}", [
            'score' => 12,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->patchJson("/api/grades/{$grade->id}", [
            'score' => 12,
            'reason' => 'Erreur de saisie',
        ])->assertOk();

        $this->assertTrue(
            AuditLog::query()->where('action', 'grade.updated')->where('reason', 'Erreur de saisie')->exists()
        );
    }

    public function test_grade_write_is_rejected_on_closed_year(): void
    {
        [$catechist, $enrollment, $evaluation] = $this->gradeContext();
        $evaluation->year->forceFill(['status' => CatechesisYearStatus::Cloturee])->save();
        Sanctum::actingAs($catechist);

        $this->postJson('/api/grades', [
            'evaluation_id' => $evaluation->id,
            'enrollment_id' => $enrollment->id,
            'score' => 11,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['evaluation_id']);
    }

    public function test_replaying_grade_client_uuid_does_not_duplicate(): void
    {
        [$catechist, $enrollment, $evaluation] = $this->gradeContext();
        Sanctum::actingAs($catechist);
        $uuid = '550e8400-e29b-41d4-a716-446655440099';

        $payload = [
            'evaluation_id' => $evaluation->id,
            'enrollment_id' => $enrollment->id,
            'score' => 13,
            'client_uuid' => $uuid,
            'client_updated_at' => '2026-11-15T10:00:00Z',
        ];

        $this->postJson('/api/grades', $payload)->assertCreated();
        $this->postJson('/api/grades', $payload)->assertOk();

        $this->assertSame(1, Grade::query()->where('client_uuid', $uuid)->count());
    }

    /**
     * @return array{0: User, 1: Enrollment, 2: Evaluation}
     */
    private function gradeContext(): array
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        $enrollment = $this->enroll($class);
        $evaluation = Evaluation::factory()->create([
            'catechesis_year_id' => $year->id,
        ]);
        $evaluation->classes()->sync([$class->id]);

        return [$catechist, $enrollment, $evaluation];
    }
}
