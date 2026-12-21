<?php

namespace Database\Seeders;

use App\Enums\SiteType;
use App\Models\Site;
use Illuminate\Database\Seeder;

class SiteSeeder extends Seeder
{
    public function run(): void
    {
        Site::query()->updateOrCreate(
            ['name' => 'Paroisse'],
            ['type' => SiteType::Paroisse, 'address' => null, 'is_active' => true],
        );

        foreach (['Station Saint-Joseph', 'Station Sainte-Marie', 'Station Saint-Pierre'] as $name) {
            Site::query()->updateOrCreate(
                ['name' => $name],
                ['type' => SiteType::Station, 'address' => null, 'is_active' => true],
            );
        }
    }
}
