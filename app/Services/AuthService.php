<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @return array{token: string, user: User}
     */
    public function login(string $identifier, string $password): array
    {
        $user = User::query()
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            $this->auditLogger->log('auth.login_failed', metadata: [
                'identifier' => $identifier,
            ]);

            throw ValidationException::withMessages([
                'identifier' => ['Identifiant ou mot de passe incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            $this->auditLogger->log('auth.login_rejected_inactive', $user, $user);

            throw ValidationException::withMessages([
                'identifier' => ['Ce compte est désactivé.'],
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $token = $user->createToken('api')->plainTextToken;

        $this->auditLogger->log('auth.login', $user, $user);

        return [
            'token' => $token,
            'user' => $user->fresh(),
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();

        $this->auditLogger->log('auth.logout', $user, $user);
    }

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Le mot de passe actuel est incorrect.'],
            ]);
        }

        $user->forceFill([
            'password' => $newPassword,
            'must_change_password' => false,
        ])->save();

        $this->auditLogger->log('auth.password_changed', $user, $user);
    }
}
