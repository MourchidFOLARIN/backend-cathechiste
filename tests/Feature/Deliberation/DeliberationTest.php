<?php

namespace Tests\Feature\Deliberation;

use App\Models\AuditLog;
use App\Models\Deliberation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class DeliberationTest extends TestCase
{
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_directeur_opens_deliberation_and_records_committee_decision(): void
    {
        $context = $this->lot3Context();
        $directeur = User::factory()->directeur()->create();
        Sanctum::actingAs($directeur);

        $this->postJson('/api/deliberations/open', [
            'catechesis_year_id' => $context['year']->id,
            'reason' => 'Ouverture de la délibération',
        ])->assertOk()
            ->assertJsonPath('data.status', 'en_deliberation');

        $this->putJson('/api/deliberations/'.$context['enrollment']->id, [
            'decision' => 'admis',
            'committee_meeting_on' => '2027-06-15',
        ])->assertOk()
            ->assertJsonPath('data.decision_comite', 'admis')
            ->assertJsonPath('data.decision_automatique', 'admis');

        $this->assertDatabaseHas('deliberations', [
            'enrollment_id' => $context['enrollment']->id,
            'decision_comite' => 'admis',
        ]);
    }

    public function test_committee_modification_requires_reason(): void
    {
        $context = $this->lot3Context(score: 8);
        $this->openDeliberation($context['year']);
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->putJson('/api/deliberations/'.$context['enrollment']->id, [
            'decision' => 'admis',
            'committee_meeting_on' => '2027-06-15',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_cure_can_override_in_both_directions_with_reason_and_audit_trace(): void
    {
        $context = $this->lot3Context();
        $this->openDeliberation($context['year']);
        Sanctum::actingAs(User::factory()->directeur()->create());
        $this->putJson('/api/deliberations/'.$context['enrollment']->id, [
            'decision' => 'admis',
            'committee_meeting_on' => '2027-06-15',
        ])->assertOk();

        $cure = User::factory()->cure()->create();
        Sanctum::actingAs($cure);

        $this->postJson('/api/deliberations/'.$context['enrollment']->id.'/cure', [
            'decision' => 'refuse',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->postJson('/api/deliberations/'.$context['enrollment']->id.'/cure', [
            'decision' => 'refuse',
            'reason' => 'Absences répétées',
        ])->assertOk()
            ->assertJsonPath('data.decision_cure', 'refuse')
            ->assertJsonPath('data.decision_automatique', 'admis')
            ->assertJsonPath('data.decision_comite', 'admis');

        $this->postJson('/api/deliberations/'.$context['enrollment']->id.'/cure', [
            'decision' => 'admis',
            'reason' => 'Progression confirmée',
        ])->assertOk()
            ->assertJsonPath('data.decision_cure', 'admis');

        $this->assertTrue(
            AuditLog::query()->where('action', 'deliberation.cure_adjusted')->where('reason', 'Progression confirmée')->exists()
        );

        $trace = Deliberation::query()->where('enrollment_id', $context['enrollment']->id)->first();
        $this->assertSame('admis', $trace->decision_automatique->value);
        $this->assertSame('admis', $trace->decision_comite->value);
        $this->assertSame('admis', $trace->decision_cure->value);
    }

    public function test_cure_validates_class_then_site_then_parish(): void
    {
        $context = $this->lot3Context();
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

        $this->assertDatabaseHas('deliberations', [
            'enrollment_id' => $context['enrollment']->id,
            'decision_finale' => 'admis',
        ]);

        $this->postJson('/api/deliberations/validate-site', [
            'catechesis_year_id' => $context['year']->id,
            'site_id' => $context['site']->id,
        ])->assertOk();

        $this->postJson('/api/deliberations/validate-parish', [
            'catechesis_year_id' => $context['year']->id,
        ])->assertOk()
            ->assertJsonPath('data.parish_validated_at', fn ($value) => $value !== null);
    }

    public function test_catechist_cannot_record_committee_decision(): void
    {
        $context = $this->lot3Context();
        $this->openDeliberation($context['year']);
        Sanctum::actingAs($context['catechist']);

        $this->putJson('/api/deliberations/'.$context['enrollment']->id, [
            'decision' => 'admis',
            'committee_meeting_on' => '2027-06-15',
        ])->assertForbidden();
    }
}
