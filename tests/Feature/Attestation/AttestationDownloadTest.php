<?php

namespace Tests\Feature\Attestation;

use App\Models\Attendance;
use App\Models\Attestation;
use App\Models\CatechesisSession;
use App\Models\Catechumen;
use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class AttestationDownloadTest extends TestCase
{
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_level_5_attestation_can_be_downloaded_as_pdf_after_closure(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite(), 5, 'Niveau 5 A');
        $catechumen = Catechumen::factory()->create([
            'last_name' => 'Exemple',
            'first_names' => 'Factice',
        ]);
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
            'score' => 16,
        ]);

        $this->openDeliberation($year);
        Sanctum::actingAs(User::factory()->directeur()->create());
        $this->putJson('/api/deliberations/'.$enrollment->id, [
            'decision' => 'admis',
            'committee_meeting_on' => '2027-06-15',
        ])->assertOk();
        Sanctum::actingAs(User::factory()->cure()->create());
        $this->postJson('/api/deliberations/validate-class', ['catechesis_class_id' => $class->id])->assertOk();
        $this->postJson('/api/closure/'.$year->id)->assertOk();

        $attestation = Attestation::query()->where('enrollment_id', $enrollment->id)->firstOrFail();

        $response = $this->get('/api/attestations/'.$attestation->id.'/download');

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $this->getJson('/api/catechumens/'.$catechumen->id.'/attestation')
            ->assertOk()
            ->assertJsonPath('data.id', $attestation->id);
    }

    public function test_catechist_from_another_class_cannot_download_attestation(): void
    {
        $attestation = Attestation::factory()->create();
        Sanctum::actingAs(User::factory()->catechiste()->create());

        $this->get('/api/attestations/'.$attestation->id.'/download')->assertForbidden();
    }
}
