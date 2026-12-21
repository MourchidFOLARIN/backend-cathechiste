<?php

namespace Tests\Feature\Evaluation;

use App\Models\Level;
use App\Models\User;
use App\Notifications\EvaluationScheduled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class EvaluationTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_directeur_creates_evaluation_and_notifies_concerned_catechist(): void
    {
        Notification::fake();

        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        $otherCatechist = User::factory()->catechiste()->create();
        $otherClass = $this->makeClass($year, $this->stationSite(), 2, 'Autre');
        $this->assignCatechist($otherCatechist, $otherClass);
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->postJson('/api/evaluations', [
            'catechesis_year_id' => $year->id,
            'title' => 'Devoir n°1',
            'held_on' => '2026-11-15',
            'level_ids' => [Level::query()->where('number', 1)->value('id')],
            'reason' => 'Calendrier du premier trimestre',
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Devoir n°1')
            ->assertJsonPath('data.max_score', '20.00');

        Notification::assertSentTo($catechist, EvaluationScheduled::class);
        Notification::assertNotSentTo($otherCatechist, EvaluationScheduled::class);
    }

    public function test_evaluation_notification_is_persisted_in_app(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/evaluations', [
            'catechesis_year_id' => $year->id,
            'title' => 'Devoir n°2',
            'held_on' => '2026-11-20',
            'catechesis_class_ids' => [$class->id],
        ])->assertCreated();

        $this->assertSame(1, $catechist->fresh()->notifications()->count());
        $this->assertSame('Devoir n°2', $catechist->fresh()->notifications()->first()->data['title']);
    }

    public function test_catechist_cannot_create_evaluation(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        Sanctum::actingAs($catechist);

        $this->postJson('/api/evaluations', [
            'catechesis_year_id' => $year->id,
            'title' => 'Devoir',
            'held_on' => '2026-11-15',
            'catechesis_class_ids' => [$class->id],
        ])->assertForbidden();
    }

    public function test_admin_can_plan_evaluation(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/evaluations', [
            'catechesis_year_id' => $year->id,
            'title' => 'Devoir admin',
            'held_on' => '2026-11-15',
            'catechesis_class_ids' => [$class->id],
        ])->assertCreated();
    }

    public function test_evaluation_requires_level_or_class(): void
    {
        $year = $this->openYear();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/evaluations', [
            'catechesis_year_id' => $year->id,
            'title' => 'Devoir',
            'held_on' => '2026-11-15',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['level_ids']);
    }
}
