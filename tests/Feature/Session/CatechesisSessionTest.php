<?php

namespace Tests\Feature\Session;

use App\Enums\CatechesisYearStatus;
use App\Models\CatechesisSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class CatechesisSessionTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_catechist_creates_session_for_assigned_class(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        Sanctum::actingAs($catechist);

        $this->postJson('/api/sessions', [
            'catechesis_class_id' => $class->id,
            'held_on' => '2026-10-04',
            'theme' => 'Le Credo',
            'status' => 'planned',
        ])->assertCreated()
            ->assertJsonPath('data.theme', 'Le Credo')
            ->assertJsonPath('data.status', 'planned');

        $this->assertDatabaseHas('catechesis_sessions', [
            'catechesis_class_id' => $class->id,
            'theme' => 'Le Credo',
        ]);
    }

    public function test_catechist_cannot_create_session_for_another_class(): void
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        $own = $this->makeClass($year, $site, 1, 'Sienne');
        $other = $this->makeClass($year, $site, 2, 'Autre');
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $own);
        Sanctum::actingAs($catechist);

        $this->postJson('/api/sessions', [
            'catechesis_class_id' => $other->id,
            'held_on' => '2026-10-04',
        ])->assertForbidden();
    }

    public function test_session_write_is_rejected_on_closed_year(): void
    {
        $year = $this->openYear();
        $year->forceFill(['status' => CatechesisYearStatus::Cloturee])->save();
        $class = $this->makeClass($year, $this->parishSite());
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/sessions', [
            'catechesis_class_id' => $class->id,
            'held_on' => '2026-10-04',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['catechesis_class_id']);
    }

    public function test_replaying_same_client_uuid_does_not_duplicate_session(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        Sanctum::actingAs(User::factory()->cure()->create());
        $uuid = '550e8400-e29b-41d4-a716-446655440000';

        $payload = [
            'catechesis_class_id' => $class->id,
            'held_on' => '2026-10-04',
            'theme' => 'Le Credo',
            'client_uuid' => $uuid,
            'client_updated_at' => '2026-10-04T08:00:00Z',
        ];

        $this->postJson('/api/sessions', $payload)->assertCreated();
        $this->postJson('/api/sessions', $payload)->assertOk();

        $this->assertSame(1, CatechesisSession::query()->where('client_uuid', $uuid)->count());
    }

    public function test_unauthenticated_session_list_returns_401(): void
    {
        $this->getJson('/api/sessions')->assertUnauthorized();
    }
}
