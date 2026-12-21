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

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['username' => $account['username']],
                [
                    ...$account,
                    'password' => 'password',
                    'is_active' => true,
                    'must_change_password' => false,
                ],
            );
        }
    }
}
