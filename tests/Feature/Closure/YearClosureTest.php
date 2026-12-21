<?php

namespace Tests\Feature\Closure;

use App\Enums\CatechesisYearStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\Attestation;
use App\Models\CatechesisSession;
use App\Models\CatechesisYear;
use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\Level;
use App\Models\PendingEnrollment;
use App\Models\User;
use App\Models\YearLevelSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class YearClosureTest extends TestCase
{
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_closure_check_lists_anomalies_with_correction_links(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $this->enroll($class);
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->getJson('/api/closure/'.$year->id.'/check')
            ->assertOk()
            ->assertJsonPath('complete', false)
            ->assertJsonFragment(['type' => 'missing_deliberation'])
            ->assertJsonFragment(['type' => 'class_not_validated']);
    }

    public function test_closure_is_refused_while_anomalies_remain(): void
    {
        $context = $this->lot3Context();
        $this->openDeliberation($context['year']);
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/closure/'.$context['year']->id)
            ->assertUnprocessable()
            ->assertJsonPath('complete', false)
            ->assertJsonFragment(['type' => 'missing_deliberation']);

        $this->assertSame(CatechesisYearStatus::EnDeliberation, $context['year']->fresh()->status);
    }

    public function test_closure_promotes_levels_1_to_4_keeps_refused_and_archives_level_5_without_sixth_enrollment(): void
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        $cure = User::factory()->cure()->create();
        $directeur = User::factory()->directeur()->create();

        $level1 = $this->makeClass($year, $site, 1, 'N1');
        $level5 = $this->makeClass($year, $site, 5, 'N5');
        $this->prepareClassRecords($level1);
        $this->prepareClassRecords($level5);
        $admitted = $this->completeEnrollment($level1, 14);
        $refused = $this->completeEnrollment($level1, 6);
        $level5Admitted = $this->completeEnrollment($level5, 15);
        $level5Refused = $this->completeEnrollment($level5, 5);

        $nextYear = CatechesisYear::factory()->create([
            'name' => '2058-2059',
            'starts_on' => $year->starts_on->copy()->addYear(),
            'ends_on' => $year->ends_on->copy()->addYear(),
        ]);
        foreach (Level::query()->get() as $level) {
            YearLevelSetting::factory()->create([
                'catechesis_year_id' => $nextYear->id,
                'level_id' => $level->id,
            ]);
        }
        $nextLevel2 = $this->makeClass($nextYear, $site, 2, 'N2 suivant');
        $nextLevel1 = $this->makeClass($nextYear, $site, 1, 'N1 suivant');
        $nextLevel5 = $this->makeClass($nextYear, $site, 5, 'N5 suivant');

        $this->openDeliberation($year);
        Sanctum::actingAs($directeur);
        foreach ([$admitted, $refused, $level5Admitted, $level5Refused] as $enrollment) {
            $decision = in_array($enrollment->id, [$admitted->id, $level5Admitted->id], true) ? 'admis' : 'refuse';
            $this->putJson('/api/deliberations/'.$enrollment->id, [
                'decision' => $decision,
                'committee_meeting_on' => '2027-06-15',
                'reason' => 'Décision du comité',
            ])->assertOk();
        }

        Sanctum::actingAs($cure);
        $this->postJson('/api/deliberations/validate-class', ['catechesis_class_id' => $level1->id])->assertOk();
        $this->postJson('/api/deliberations/validate-class', ['catechesis_class_id' => $level5->id])->assertOk();

        $this->postJson('/api/years/'.$year->id.'/closure', [
            'reason' => 'Clôture annuelle',
        ])->assertOk()
            ->assertJsonPath('data.status', 'cloturee');

        $this->assertDatabaseHas('enrollments', [
            'catechumen_id' => $admitted->catechumen_id,
            'catechesis_class_id' => $nextLevel2->id,
            'status' => EnrollmentStatus::Provisional->value,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'catechumen_id' => $refused->catechumen_id,
            'catechesis_class_id' => $nextLevel1->id,
            'status' => EnrollmentStatus::Provisional->value,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'catechumen_id' => $level5Refused->catechumen_id,
            'catechesis_class_id' => $nextLevel5->id,
            'status' => EnrollmentStatus::Provisional->value,
        ]);
        $this->assertSame(0, Enrollment::query()->where('catechumen_id', $level5Admitted->catechumen_id)->where('catechesis_year_id', $nextYear->id)->count());
        $this->assertNotNull(Catechumen::query()->find($level5Admitted->catechumen_id)?->archived_at);
        $this->assertTrue(Attestation::query()->where('enrollment_id', $level5Admitted->id)->exists());
        $this->assertFalse(Level::query()->where('number', 6)->exists());
        $this->assertDatabaseHas('enrollments', [
            'id' => $admitted->id,
            'snapshot_class_name' => 'N1',
            'status' => EnrollmentStatus::Completed->value,
        ]);
    }

    public function test_pending_enrollments_are_created_when_the_next_year_is_prepared(): void
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        $class = $this->makeClass($year, $site, 1, 'N1');
        $this->prepareClassRecords($class);
        $enrollment = $this->completeEnrollment($class, 14);
        $this->openDeliberation($year);

        Sanctum::actingAs(User::factory()->directeur()->create());
        $this->putJson('/api/deliberations/'.$enrollment->id, [
            'decision' => 'admis',
            'committee_meeting_on' => '2027-06-15',
        ])->assertOk();

        Sanctum::actingAs(User::factory()->cure()->create());
        $this->postJson('/api/deliberations/validate-class', ['catechesis_class_id' => $class->id])->assertOk();
        $this->postJson('/api/closure/'.$year->id)->assertOk();

        $this->assertDatabaseHas('pending_enrollments', [
            'catechumen_id' => $enrollment->catechumen_id,
            'status' => 'pending',
        ]);

        Sanctum::actingAs(User::factory()->directeur()->create());
        $created = $this->postJson('/api/years', [
            'name' => '2059-2060',
            'starts_on' => $year->starts_on->copy()->addYear()->toDateString(),
            'ends_on' => $year->ends_on->copy()->addYear()->toDateString(),
            'reason' => 'Préparation de l\'année suivante',
        ])->assertCreated();

        $nextYearId = $created->json('data.id');
        $nextClass = $this->makeClass(CatechesisYear::query()->findOrFail($nextYearId), $site, 2, 'N2');

        Sanctum::actingAs(User::factory()->cure()->create());
        $this->postJson('/api/classes', [
            'catechesis_year_id' => $nextYearId,
            'site_id' => $site->id,
            'level_id' => Level::query()->where('number', 2)->value('id'),
            'name' => 'N2 bis',
        ])->assertCreated();

        $this->assertTrue(
            Enrollment::query()
                ->where('catechumen_id', $enrollment->catechumen_id)
                ->where('catechesis_year_id', $nextYearId)
                ->where('status', EnrollmentStatus::Provisional)
                ->exists()
        );
        $this->assertSame('applied', PendingEnrollment::query()->where('catechumen_id', $enrollment->catechumen_id)->value('status')?->value
            ?? PendingEnrollment::query()->where('catechumen_id', $enrollment->catechumen_id)->value('status'));
        $this->assertNotNull($nextClass);
    }

    public function test_closed_year_rejects_grade_and_class_updates(): void
    {
        $context = $this->lot3Context();
        $this->finishAndClose($context);
        Sanctum::actingAs($context['catechist']);

        $this->postJson('/api/grades', [
            'evaluation_id' => $context['evaluation']->id,
            'enrollment_id' => $context['enrollment']->id,
            'score' => 11,
            'reason' => 'Correction tardive',
        ])->assertUnprocessable();

        Sanctum::actingAs(User::factory()->cure()->create());
        $this->patchJson('/api/classes/'.$context['class']->id, [
            'name' => 'Nom modifié',
        ])->assertForbidden();

        $this->assertSame('Niveau 1 A', $context['class']->fresh()->name);
        $this->assertSame('Niveau 1 A', $context['enrollment']->fresh()->snapshot_class_name);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function finishAndClose(array $context): void
    {
        $this->openDeliberation($context['year']);
        Sanctum::actingAs(User::factory()->directeur()->create());
        $this->putJson('/api/deliberations/'.$context['enrollment']->id, [
            'decision' => 'admis',
            'committee_meeting_on' => '2027-06-15',
        ])->assertOk();
        Sanctum::actingAs(User::factory()->cure()->create());
        $this->postJson('/api/deliberations/validate-class', [
            'catechesis_class_id' => $context['class']->id,
        ])->assertOk();
        $this->postJson('/api/closure/'.$context['year']->id)->assertOk();
    }

    /** @var array<int, array{session: CatechesisSession, evaluation: Evaluation}> */
    private array $classRecords = [];

    private function prepareClassRecords($class): void
    {
        $session = CatechesisSession::factory()->create([
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $class->catechesis_year_id,
        ]);
        $evaluation = Evaluation::factory()->create([
            'catechesis_year_id' => $class->catechesis_year_id,
        ]);
        $evaluation->classes()->sync([$class->id]);

        $this->classRecords[$class->id] = compact('session', 'evaluation');
    }

    private function completeEnrollment($class, float $score): Enrollment
    {
        $enrollment = $this->enroll($class);
        $records = $this->classRecords[$class->id];
        Attendance::factory()->create([
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $records['session']->id,
            'status' => 'present',
        ]);
        Grade::factory()->create([
            'evaluation_id' => $records['evaluation']->id,
            'enrollment_id' => $enrollment->id,
            'score' => $score,
        ]);

        return $enrollment;
    }
}
