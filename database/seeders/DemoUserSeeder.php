<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Administrateur technique',
                'username' => 'admin',
                'email' => 'admin@paroisse.test',
                'role' => UserRole::AdminTechnique,
            ],
            [
                'name' => 'Curé principal',
                'username' => 'cure',
                'email' => 'cure@paroisse.test',
                'role' => UserRole::CurePrincipal,
            ],
            [
                'name' => 'Directeur paroissial',
                'username' => 'directeur',
                'email' => 'directeur@paroisse.test',
                'role' => UserRole::DirecteurParoissial,
            ],
        ];

        $defaultPassword = (string) config('catechesis.pilot_default_password');

        if ($defaultPassword === '') {
            $defaultPassword = 'password';
        }

        foreach ($accounts as $account) {
            $existing = User::query()->where('username', $account['username'])->first();

            if ($existing !== null) {
                continue;
            }

            User::query()->create([
                ...$account,
                'password' => $defaultPassword,
                'is_active' => true,
                'must_change_password' => false,
            ]);
        }
    }
}
