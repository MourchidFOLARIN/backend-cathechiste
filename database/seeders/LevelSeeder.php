<?php

namespace Database\Seeders;

use App\Models\Level;
use Illuminate\Database\Seeder;

class LevelSeeder extends Seeder
{
    public function run(): void
    {
        foreach (range(1, 5) as $number) {
            Level::query()->updateOrCreate(
                ['number' => $number],
                ['name' => 'Niveau '.$number],
            );
        }
    }
}
