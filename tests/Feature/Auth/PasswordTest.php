<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_temporary_password_cannot_access_business_routes(): void
    {
        $user = User::factory()->mustChangePassword()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/sites')
            ->assertForbidden()
            ->assertJsonPath('must_change_password', true);
    }

    public function test_user_can_change_temporary_password(): void
    {
        $user = User::factory()->mustChangePassword()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/auth/change-password', [
            'current_password' => 'password',
            'password' => 'NouveauPass1',
            'password_confirmation' => 'NouveauPass1',
        ])->assertOk()
            ->assertJsonPath('must_change_password', false);

        $this->assertFalse($user->fresh()->must_change_password);

        $this->getJson('/api/sites')->assertOk();
    }

    public function test_change_password_returns_422_when_current_password_is_wrong(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/auth/change-password', [
            'current_password' => 'incorrect',
            'password' => 'NouveauPass1',
            'password_confirmation' => 'NouveauPass1',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);
    }

    public function test_admin_reset_returns_temporary_password_and_forces_change(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->catechiste()->create();
        Sanctum::actingAs($admin);

        $response = $this->postJson("/api/users/{$target->id}/reset-password", [
            'reason' => 'Oubli du mot de passe',
        ]);

        $response->assertOk()
            ->assertJsonPath('must_change_password', true);

        $this->assertNotEmpty($response->json('temporary_password'));
        $this->assertTrue($target->fresh()->must_change_password);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.password_reset',
            'auditable_id' => $target->id,
        ]);
    }

    public function test_catechist_cannot_reset_another_password(): void
    {
        $catechist = User::factory()->catechiste()->create();
        $target = User::factory()->catechiste()->create();
        Sanctum::actingAs($catechist);

        $this->postJson("/api/users/{$target->id}/reset-password")
            ->assertForbidden();
    }
}
