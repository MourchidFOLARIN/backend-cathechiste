<?php

namespace Tests\Feature\Session;

use App\Models\Mass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class MassTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_cure_creates_mass_for_parish_site(): void
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/masses', [
            'site_id' => $site->id,
            'catechesis_year_id' => $year->id,
            'held_on' => '2026-10-05',
            'label' => 'Messe du dimanche',
        ])->assertCreated()
            ->assertJsonPath('data.label', 'Messe du dimanche');

        $this->assertDatabaseHas('masses', [
            'site_id' => $site->id,
            'label' => 'Messe du dimanche',
        ]);
    }

    public function test_local_manager_cannot_create_mass_on_another_station(): void
    {
        $year = $this->openYear();
        $own = $this->stationSite('Station A');
        $other = $this->stationSite('Station B');
        $responsable = User::factory()->responsableLocal()->create();
        $this->assignResponsable($responsable, $own, $year);
        Sanctum::actingAs($responsable);

        $this->postJson('/api/masses', [
            'site_id' => $other->id,
            'catechesis_year_id' => $year->id,
            'held_on' => '2026-10-05',
            'label' => 'Messe',
        ])->assertForbidden();
    }

    public function test_catechist_lists_only_masses_of_visible_sites(): void
    {
        $year = $this->openYear();
        $parish = $this->parishSite();
        $station = $this->stationSite();
        $class = $this->makeClass($year, $parish);
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        Mass::factory()->create(['site_id' => $parish->id, 'catechesis_year_id' => $year->id, 'label' => 'Paroisse']);
        Mass::factory()->create(['site_id' => $station->id, 'catechesis_year_id' => $year->id, 'label' => 'Station']);
        Sanctum::actingAs($catechist);

        $this->getJson('/api/masses')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.label', 'Paroisse');
    }

    public function test_mass_requires_label(): void
    {
        $year = $this->openYear();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/masses', [
            'site_id' => $this->parishSite()->id,
            'catechesis_year_id' => $year->id,
            'held_on' => '2026-10-05',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['label'])
            ->assertJsonPath('errors.label.0', 'Le libellé de la messe est obligatoire.');
    }
}
