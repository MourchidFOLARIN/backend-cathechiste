<?php

namespace Tests\Feature;

use App\Enums\CatechesisYearStatus;
use App\Models\CatechesisYear;
use App\Models\Level;
use App\Models\Site;
use App\Models\User;
use App\Models\YearLevelSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederIdempotenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_running_database_seeder_twice_creates_no_duplicates_and_keeps_changed_password(): void
    {
        config(['catechesis.pilot_default_password' => 'pilot-local']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Level::query()->count());
        $this->assertSame(4, Site::query()->count());
        $this->assertSame(3, User::query()->count());
        $this->assertSame(1, CatechesisYear::query()->count());
        $this->assertSame(5, YearLevelSetting::query()->count());

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->assertTrue(Hash::check('pilot-local', $admin->password));

        $admin->forceFill(['password' => 'changed-pilot-pass'])->save();
        $year = CatechesisYear::query()->where('name', '2026-2027')->firstOrFail();
        $year->forceFill([
            'status' => CatechesisYearStatus::Ouverte,
            'opened_at' => now(),
        ])->save();
        Level::query()->where('number', 1)->update(['name' => 'Niveau 1 paroisse']);
        Site::query()->where('name', 'Paroisse')->update(['address' => 'Place de l\'église']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Level::query()->count());
        $this->assertSame(4, Site::query()->count());
        $this->assertSame(3, User::query()->whereIn('username', ['admin', 'cure', 'directeur'])->count());
        $this->assertSame(3, User::query()->count());
        $this->assertSame(1, CatechesisYear::query()->count());
        $this->assertSame(5, YearLevelSetting::query()->count());

        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $this->assertTrue(Hash::check('changed-pilot-pass', $admin->password));
        $this->assertFalse(Hash::check('pilot-local', $admin->password));
        $this->assertSame(CatechesisYearStatus::Ouverte, $year->fresh()->status);
        $this->assertSame('Niveau 1 paroisse', Level::query()->where('number', 1)->value('name'));
        $this->assertSame('Place de l\'église', Site::query()->where('name', 'Paroisse')->value('address'));
        $this->assertTrue(Hash::check('pilot-local', User::query()->where('username', 'cure')->firstOrFail()->password));
        $this->assertTrue(Hash::check('pilot-local', User::query()->where('username', 'directeur')->firstOrFail()->password));
    }
}
