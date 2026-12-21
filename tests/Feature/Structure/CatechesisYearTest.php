<?php

namespace Tests\Feature\Structure;

use App\Enums\CatechesisYearStatus;
use App\Models\CatechesisYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class CatechesisYearTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_directeur_creates_prepared_year_with_default_settings(): void
    {
        $this->seedLevels();
        Sanctum::actingAs(User::factory()->directeur()->create());

        $response = $this->postJson('/api/years', [
            'name' => '2027-2028',
            'starts_on' => '2027-09-01',
            'ends_on' => '2028-06-30',
            'reason' => 'Préparation du comité de rentrée',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'preparee')
            ->assertJsonCount(5, 'data.level_settings');

        $this->assertDatabaseHas('catechesis_years', [
            'name' => '2027-2028',
            'status' => CatechesisYearStatus::Preparee->value,
        ]);
    }

    public function test_year_creation_requires_reason_for_shared_directeur_account(): void
    {
        $this->seedLevels();
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->postJson('/api/years', [
            'name' => '2027-2028',
            'starts_on' => '2027-09-01',
            'ends_on' => '2028-06-30',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_cure_cannot_create_year(): void
    {
        $this->seedLevels();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/years', [
            'name' => '2027-2028',
            'starts_on' => '2027-09-01',
            'ends_on' => '2028-06-30',
            'reason' => 'Tentative',
        ])->assertForbidden();
    }

    public function test_proposed_settings_copy_previous_year_thresholds(): void
    {
        $previous = $this->preparedYear();
        $previous->levelSettings()->update(['min_average' => 12, 'min_attendance_rate' => 80]);

        $year = CatechesisYear::factory()->create(['starts_on' => '2028-09-01']);
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->getJson("/api/years/{$year->id}/proposed-settings")
            ->assertOk()
            ->assertJsonPath('data.0.min_average', '12.00')
            ->assertJsonPath('data.0.min_attendance_rate', '80.00');
    }

    public function test_cure_launches_year_and_freezes_settings(): void
    {
        $year = $this->preparedYear();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson("/api/years/{$year->id}/launch")
            ->assertOk()
            ->assertJsonPath('data.status', 'ouverte');

        $year->refresh();
        $this->assertSame(CatechesisYearStatus::Ouverte, $year->status);
        $this->assertNotNull($year->settings_frozen_at);
    }

    public function test_settings_cannot_be_changed_after_launch(): void
    {
        $year = $this->preparedYear();
        $cure = User::factory()->cure()->create();
        Sanctum::actingAs($cure);
        $this->postJson("/api/years/{$year->id}/launch")->assertOk();

        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->putJson("/api/years/{$year->id}/settings", [
            'reason' => 'Ajustement tardif',
            'settings' => $year->levelSettings->map(fn ($setting) => [
                'level_id' => $setting->level_id,
                'min_average' => 11,
                'min_attendance_rate' => 70,
                'session_weight' => 50,
                'mass_weight' => 50,
                'default_coefficient' => 1,
            ])->all(),
        ])->assertForbidden();
    }

    public function test_directeur_cannot_launch_year(): void
    {
        $year = $this->preparedYear();
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->postJson("/api/years/{$year->id}/launch")->assertForbidden();
    }
}
