<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Attestation;
use App\Models\CatechesisSession;
use App\Models\Catechumen;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\ClosesCatechesisYear;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class CatechumenHistoryTest extends TestCase
{
    use ClosesCatechesisYear;
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_history_lists_closed_year_with_snapshot_identity_and_results(): void
    {
        $context = $this->lot3Context(score: 16);
        $context['catechist']->forceFill(['name' => 'Marie Catéchiste'])->save();
        $this->deliberateAndClose($context['year'], [$context['enrollment']], [$context['class']]);

        $context['class']->forceFill(['name' => 'Nouveau nom'])->save();
        $context['catechist']->forceFill(['name' => 'Autre nom'])->save();

        Sanctum::actingAs(User::factory()->cure()->create());

        $this->getJson('/api/catechumens/'.$context['enrollment']->catechumen_id.'/history')
            ->assertOk()
            ->assertJsonPath('data.years.0.class_name', 'Niveau 1 A')
            ->assertJsonPath('data.years.0.catechist_name', 'Marie Catéchiste')
            ->assertJsonPath('data.years.0.weighted_average', 16)
            ->assertJsonPath('data.years.0.decision', 'admis')
            ->assertJsonPath('data.years.0.from_snapshot', true)
            ->assertJsonPath('data.years.0.bulletin_path', '/api/reports/enrollments/'.$context['enrollment']->id.'/bulletin');
    }

    public function test_history_exposes_level_5_attestation_download_link(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite(), 5, 'Niveau 5 A');
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        $catechumen = Catechumen::factory()->create();
        $enrollment = $this->enroll($class, $catechumen);
        $session = CatechesisSession::factory()->create([
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $year->id,
        ]);
        Attendance::factory()->create([
            'enrollment_id' => $enrollment->id,
            'catechesis_session_id' => $session->id,
        ]);
        $evaluation = Evaluation::factory()->create(['catechesis_year_id' => $year->id]);
        $evaluation->classes()->sync([$class->id]);
        Grade::factory()->create([
            'evaluation_id' => $evaluation->id,
            'enrollment_id' => $enrollment->id,
            'score' => 15,
        ]);

        $this->deliberateAndClose($year, [$enrollment], [$class]);

        $attestation = Attestation::query()->where('enrollment_id', $enrollment->id)->firstOrFail();

        Sanctum::actingAs($catechumen->user);
        $this->getJson('/api/catechumens/'.$catechumen->id.'/history')
            ->assertOk()
            ->assertJsonPath('data.attestation.id', $attestation->id)
            ->assertJsonPath('data.attestation.download_path', '/api/attestations/'.$attestation->id.'/download')
            ->assertJsonPath('data.years.0.attestation.id', $attestation->id);

        $this->get('/api/attestations/'.$attestation->id.'/download')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->getJson('/api/catechumens/'.$catechumen->id.'/attestation')
            ->assertOk()
            ->assertJsonPath('data.id', $attestation->id);
    }

    public function test_catechumen_cannot_view_another_history(): void
    {
        $context = $this->lot3Context();
        $other = Catechumen::factory()->create();
        Sanctum::actingAs($other->user);

        $this->getJson('/api/catechumens/'.$context['enrollment']->catechumen_id.'/history')
            ->assertForbidden();
    }

    public function test_responsable_local_cannot_view_history_from_another_site(): void
    {
        $context = $this->lot3Context();
        $station = $this->stationSite();
        $responsable = User::factory()->responsableLocal()->create();
        $this->assignResponsable($responsable, $station, $context['year']);
        Sanctum::actingAs($responsable);

        $this->getJson('/api/catechumens/'.$context['enrollment']->catechumen_id.'/history')
            ->assertForbidden();
    }
}
