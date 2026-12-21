<?php

namespace Tests\Feature;

use App\Models\Catechumen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\ClosesCatechesisYear;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class ReportCardTest extends TestCase
{
    use ClosesCatechesisYear;
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_bulletin_json_contains_average_grades_attendance_and_decision(): void
    {
        $context = $this->lot3Context(score: 14);
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->getJson('/api/reports/enrollments/'.$context['enrollment']->id.'/bulletin')
            ->assertOk()
            ->assertJsonPath('data.enrollment_id', $context['enrollment']->id)
            ->assertJsonPath('data.weighted_average', 14)
            ->assertJsonPath('data.decision_automatique', 'admis')
            ->assertJsonPath('data.grades.0.score', 14)
            ->assertJsonPath('data.attendances.sessions.0.status', 'present')
            ->assertJsonPath('data.attendances.masses.0.status', 'present')
            ->assertJsonPath('data.class.name', 'Niveau 1 A');
    }

    public function test_bulletin_pdf_is_downloadable(): void
    {
        $context = $this->lot3Context();
        Sanctum::actingAs(User::factory()->cure()->create());

        $response = $this->get('/api/reports/enrollments/'.$context['enrollment']->id.'/bulletin.pdf');

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_closed_year_bulletin_stays_identical_after_renames_and_a_later_closure(): void
    {
        $context = $this->lot3Context(score: 15);
        $context['catechist']->forceFill(['name' => 'Catéchiste Origine'])->save();
        $this->deliberateAndClose($context['year'], [$context['enrollment']], [$context['class']]);

        Sanctum::actingAs(User::factory()->cure()->create());
        $first = $this->getJson('/api/reports/enrollments/'.$context['enrollment']->id.'/bulletin')
            ->assertOk()
            ->assertJsonPath('data.from_snapshot', true)
            ->assertJsonPath('data.class.name', 'Niveau 1 A')
            ->json('data');

        $context['class']->forceFill(['name' => 'Classe renommée'])->save();
        $context['site']->forceFill(['name' => 'Site renommé'])->save();
        $context['catechist']->forceFill(['name' => 'Catéchiste renommé'])->save();

        $next = $this->lot3Context(levelNumber: 2, score: 12);
        $this->deliberateAndClose($next['year'], [$next['enrollment']], [$next['class']]);

        Sanctum::actingAs(User::factory()->cure()->create());
        $second = $this->getJson('/api/reports/enrollments/'.$context['enrollment']->id.'/bulletin')
            ->assertOk()
            ->json('data');

        $this->assertSame($first, $second);
        $this->assertSame('Niveau 1 A', $second['class']['name']);
        $this->assertSame('Catéchiste Origine', $second['class']['catechist_name']);
        $this->assertSame('Paroisse', $second['class']['site_name']);
    }

    public function test_catechumen_cannot_view_another_catechumen_bulletin(): void
    {
        $context = $this->lot3Context();
        $other = Catechumen::factory()->create();
        Sanctum::actingAs($other->user);

        $this->getJson('/api/reports/enrollments/'.$context['enrollment']->id.'/bulletin')
            ->assertForbidden();
    }

    public function test_catechist_from_another_class_cannot_view_bulletin(): void
    {
        $context = $this->lot3Context();
        Sanctum::actingAs(User::factory()->catechiste()->create());

        $this->getJson('/api/reports/enrollments/'.$context['enrollment']->id.'/bulletin')
            ->assertForbidden();
    }

    public function test_catechumen_can_view_own_bulletin(): void
    {
        $context = $this->lot3Context();
        $context['enrollment']->load('catechumen.user');
        Sanctum::actingAs($context['enrollment']->catechumen->user);

        $this->getJson('/api/reports/catechumens/'.$context['enrollment']->catechumen_id.'/years/'.$context['year']->id.'/bulletin')
            ->assertOk()
            ->assertJsonPath('data.enrollment_id', $context['enrollment']->id);
    }

    public function test_unauthenticated_bulletin_returns_401(): void
    {
        $context = $this->lot3Context();

        $this->getJson('/api/reports/enrollments/'.$context['enrollment']->id.'/bulletin')
            ->assertUnauthorized();
    }
}
