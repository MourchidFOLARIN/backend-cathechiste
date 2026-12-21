<?php

namespace Tests\Feature\Structure;

use App\Models\Level;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\LevelSeeder;
use Database\Seeders\SiteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteAndLevelTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_five_levels_and_four_sites(): void
    {
        $this->seed([LevelSeeder::class, SiteSeeder::class]);

        $this->assertSame(5, Level::query()->count());
        $this->assertSame(4, Site::query()->count());
        $this->assertSame(1, Site::query()->where('type', 'paroisse')->count());
        $this->assertSame(3, Site::query()->where('type', 'station')->count());
    }

    public function test_cure_creates_station(): void
    {
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/sites', [
            'name' => 'Station Sainte-Anne',
            'type' => 'station',
            'address' => 'Quartier nord',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Station Sainte-Anne')
            ->assertJsonPath('data.type', 'station');
    }

    public function test_catechist_cannot_create_site(): void
    {
        Sanctum::actingAs(User::factory()->catechiste()->create());

        $this->postJson('/api/sites', [
            'name' => 'Interdit',
            'type' => 'station',
        ])->assertForbidden();
    }

    public function test_admin_cannot_list_sites(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/sites')->assertForbidden();
    }

    public function test_authenticated_pedagogical_user_lists_levels(): void
    {
        $this->seed(LevelSeeder::class);
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->getJson('/api/levels')
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_store_site_returns_422_when_name_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/sites', [
            'type' => 'station',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }
}
