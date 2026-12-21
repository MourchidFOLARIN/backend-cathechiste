<?php

namespace Tests\Feature\Structure;

use App\Models\Assignment;
use App\Models\Level;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class ClassAndAssignmentTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_cure_creates_class_for_year_site_and_level(): void
    {
        $year = $this->preparedYear();
        $site = $this->parishSite();
        $level = Level::query()->where('number', 1)->firstOrFail();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/classes', [
            'catechesis_year_id' => $year->id,
            'site_id' => $site->id,
            'level_id' => $level->id,
            'name' => 'Niveau 1 Paroisse',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Niveau 1 Paroisse');
    }

    public function test_cure_assigns_catechist_and_keeps_history_when_replaced(): void
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        $class = $this->makeClass($year, $site);
        $first = User::factory()->catechiste()->create();
        $second = User::factory()->catechiste()->create();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/assignments', [
            'type' => 'catechiste',
            'user_id' => $first->id,
            'catechesis_year_id' => $year->id,
            'catechesis_class_id' => $class->id,
        ])->assertCreated();

        $this->postJson('/api/assignments', [
            'type' => 'catechiste',
            'user_id' => $second->id,
            'catechesis_year_id' => $year->id,
            'catechesis_class_id' => $class->id,
        ])->assertCreated();

        $this->assertSame(2, Assignment::query()->where('catechesis_class_id', $class->id)->count());
        $this->assertSame(1, Assignment::query()->where('catechesis_class_id', $class->id)->where('is_active', true)->count());
        $this->assertTrue(Assignment::query()->where('user_id', $second->id)->where('is_active', true)->exists());
    }

    public function test_cure_assigns_local_manager_to_station(): void
    {
        $year = $this->openYear();
        $station = $this->stationSite();
        $responsable = User::factory()->responsableLocal()->create();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/assignments', [
            'type' => 'responsable_local',
            'user_id' => $responsable->id,
            'catechesis_year_id' => $year->id,
            'site_id' => $station->id,
        ])->assertCreated()
            ->assertJsonPath('data.site_id', $station->id);
    }

    public function test_assignment_returns_422_when_catechist_role_is_wrong(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/assignments', [
            'type' => 'catechiste',
            'user_id' => User::factory()->responsableLocal()->create()->id,
            'catechesis_year_id' => $year->id,
            'catechesis_class_id' => $class->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['user_id']);
    }
}
