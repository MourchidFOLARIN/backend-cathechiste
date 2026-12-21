<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_username_returns_token_user_and_password_flag(): void
    {
        $user = User::factory()->catechiste()->create([
            'username' => 'jean.catechiste',
            'must_change_password' => true,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'identifier' => 'jean.catechiste',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('must_change_password', true)
            ->assertJsonPath('user.username', 'jean.catechiste')
            ->assertJsonPath('user.role', 'catechiste');

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
        ]);
    }

    public function test_login_with_email_succeeds(): void
    {
        User::factory()->cure()->create([
            'email' => 'cure@paroisse.test',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'cure@paroisse.test',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('user.email', 'cure@paroisse.test');
    }

    public function test_login_returns_422_when_credentials_are_invalid(): void
    {
        User::factory()->create(['username' => 'marie']);

        $this->postJson('/api/auth/login', [
            'identifier' => 'marie',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['identifier']);

        $this->assertTrue(AuditLog::query()->where('action', 'auth.login_failed')->exists());
    }

    public function test_login_returns_422_when_account_is_disabled(): void
    {
        User::factory()->inactive()->create(['username' => 'ancien']);

        $this->postJson('/api/auth/login', [
            'identifier' => 'ancien',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['identifier']);
    }

    public function test_login_returns_422_when_identifier_is_missing(): void
    {
        $this->postJson('/api/auth/login', [
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['identifier']);
    }

    public function test_me_returns_401_when_no_token_is_provided(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_authenticated_user_can_read_profile_and_logout(): void
    {
        $user = User::factory()->admin()->create();

        $token = $this->postJson('/api/auth/login', [
            'identifier' => $user->username,
            'password' => 'password',
        ])->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.logout',
        ]);
    }
}
