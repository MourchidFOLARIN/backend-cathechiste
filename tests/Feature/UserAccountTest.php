<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_staff_account_with_temporary_password(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->postJson('/api/users', [
            'name' => 'Paul Catéchiste',
            'username' => 'paul.catechiste',
            'email' => 'paul@paroisse.test',
            'role' => 'catechiste',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.username', 'paul.catechiste')
            ->assertJsonPath('user.must_change_password', true);

        $this->assertNotEmpty($response->json('temporary_password'));
        $this->assertDatabaseHas('users', [
            'username' => 'paul.catechiste',
            'role' => 'catechiste',
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_create_catechumen_account_directly(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/users', [
            'name' => 'Enfant',
            'username' => 'enfant',
            'role' => 'catechumene',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }

    public function test_deactivating_account_keeps_the_user_row(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->catechiste()->create();
        Sanctum::actingAs($admin);

        $this->postJson("/api/users/{$target->id}/deactivate", [
            'reason' => 'Fin de mission',
        ])->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'is_active' => false,
        ]);
        $this->assertNotNull($target->fresh()->deactivated_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deactivated',
            'auditable_id' => $target->id,
        ]);
    }

    public function test_disabled_account_token_is_rejected(): void
    {
        $user = User::factory()->catechiste()->create();
        $token = $user->createToken('api')->plainTextToken;

        $user->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertForbidden();
    }

    public function test_admin_cannot_delete_user(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->catechiste()->create();
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/users/{$target->id}")->assertStatus(405);
        $this->assertModelExists($target);
    }

    public function test_directeur_cannot_list_accounts(): void
    {
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->getJson('/api/users')->assertForbidden();
    }
}
