<?php

namespace Tests\Feature\Authorization;

use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class PerimeterTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_catechist_sees_only_assigned_class(): void
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        $own = $this->makeClass($year, $site, 1, 'Sienne');
        $other = $this->makeClass($year, $site, 2, 'Autre');
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $own);
        Sanctum::actingAs($catechist);

        $this->getJson('/api/classes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);

        $this->getJson("/api/classes/{$other->id}")->assertForbidden();
    }

    public function test_local_manager_sees_only_own_station(): void
    {
        $year = $this->openYear();
        $station = $this->stationSite('Station A');
        $otherStation = $this->stationSite('Station B');
        $ownClass = $this->makeClass($year, $station, 1, 'Station A 1');
        $otherClass = $this->makeClass($year, $otherStation, 1, 'Station B 1');
        $responsable = User::factory()->responsableLocal()->create();
        $this->assignResponsable($responsable, $station, $year);
        Sanctum::actingAs($responsable);

        $this->getJson('/api/classes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownClass->id);

        $this->getJson("/api/classes/{$otherClass->id}")->assertForbidden();
        $this->getJson("/api/sites/{$otherStation->id}")->assertForbidden();
    }

    public function test_cure_sees_all_classes(): void
    {
        $year = $this->openYear();
        $this->makeClass($year, $this->parishSite(), 1, 'P1');
        $this->makeClass($year, $this->stationSite(), 1, 'S1');
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->getJson('/api/classes')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_catechumen_can_read_own_record_only(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $user = User::factory()->catechumene()->create();
        $own = Catechumen::factory()->create(['user_id' => $user->id]);
        $other = Catechumen::factory()->create();
        Enrollment::factory()->create([
            'catechumen_id' => $own->id,
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $year->id,
        ]);
        Sanctum::actingAs($user);

        $this->getJson("/api/catechumens/{$own->id}")->assertOk();
        $this->getJson("/api/catechumens/{$other->id}")->assertForbidden();
        $this->postJson('/api/catechumens', [
            'last_name' => 'X',
            'first_names' => 'Y',
            'birth_date' => '2014-01-01',
            'birth_place' => 'Z',
            'sex' => 'M',
            'guardian_contact' => '1',
            'is_baptized' => false,
            'catechesis_class_id' => $class->id,
        ])->assertForbidden();
    }

    public function test_admin_cannot_read_pedagogical_year(): void
    {
        $year = $this->preparedYear();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson("/api/years/{$year->id}")->assertForbidden();
        $this->getJson('/api/audit-logs')->assertOk();
    }

    public function test_directeur_can_read_years_but_not_create_sites(): void
    {
        $this->preparedYear();
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->getJson('/api/years')->assertOk();
        $this->postJson('/api/sites', [
            'name' => 'Nouvelle station',
            'type' => 'station',
        ])->assertForbidden();
    }
}
