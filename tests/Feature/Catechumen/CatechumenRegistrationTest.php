<?php

namespace Tests\Feature\Catechumen;

use App\Models\Catechumen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class CatechumenRegistrationTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_catechist_creates_catechumen_account_and_enrollment(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        Sanctum::actingAs($catechist);

        $response = $this->postJson('/api/catechumens', [
            'last_name' => 'Koffi',
            'first_names' => 'Awa Marie',
            'birth_date' => '2014-03-12',
            'birth_place' => 'Lomé',
            'sex' => 'F',
            'guardian_contact' => '90000000',
            'email' => 'tuteur@example.test',
            'is_baptized' => false,
            'catechesis_class_id' => $class->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('catechumen.last_name', 'Koffi');

        $this->assertNotEmpty($response->json('username'));
        $this->assertNotEmpty($response->json('temporary_password'));

        $this->assertDatabaseHas('users', [
            'username' => $response->json('username'),
            'role' => 'catechumene',
            'must_change_password' => true,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'catechesis_class_id' => $class->id,
            'status' => 'active',
            'frozen_min_average' => 10,
        ]);
    }

    public function test_duplicate_is_detected_before_creation(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);

        Catechumen::factory()->create([
            'last_name' => 'Koffi',
            'normalized_last_name' => 'koffi',
            'birth_date' => '2014-03-12',
        ]);

        Sanctum::actingAs($catechist);

        $this->postJson('/api/catechumens/check-duplicate', [
            'last_name' => '  KOFFI ',
            'birth_date' => '2014-03-12',
        ])->assertOk()
            ->assertJsonPath('duplicate', true);

        $this->postJson('/api/catechumens', [
            'last_name' => 'Koffi',
            'first_names' => 'Jean',
            'birth_date' => '2014-03-12',
            'birth_place' => 'Lomé',
            'sex' => 'M',
            'guardian_contact' => '90000001',
            'is_baptized' => false,
            'catechesis_class_id' => $class->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['last_name']);
    }

    public function test_creation_returns_422_when_required_fields_are_missing(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $class);
        Sanctum::actingAs($catechist);

        $this->postJson('/api/catechumens', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['last_name', 'first_names', 'birth_date', 'catechesis_class_id']);
    }

    public function test_catechist_cannot_create_catechumen_in_another_class(): void
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        $ownClass = $this->makeClass($year, $site, 1, 'Classe A');
        $otherClass = $this->makeClass($year, $site, 2, 'Classe B');
        $catechist = User::factory()->catechiste()->create();
        $this->assignCatechist($catechist, $ownClass);
        Sanctum::actingAs($catechist);

        $this->postJson('/api/catechumens', [
            'last_name' => 'Mensah',
            'first_names' => 'Joel',
            'birth_date' => '2013-01-01',
            'birth_place' => 'Kara',
            'sex' => 'M',
            'guardian_contact' => '91111111',
            'is_baptized' => false,
            'catechesis_class_id' => $otherClass->id,
        ])->assertForbidden();
    }

    public function test_admin_cannot_list_catechumens(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/catechumens')->assertForbidden();
    }
}
