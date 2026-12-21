<?php

namespace Tests\Unit\Policies;

use App\Models\CatechesisYear;
use App\Models\Deliberation;
use App\Models\EnrollmentResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class Lot3PolicyTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_only_directeur_can_open_deliberation(): void
    {
        $year = $this->openYear();

        $this->assertTrue(User::factory()->directeur()->create()->can('openDeliberation', $year));
        $this->assertFalse(User::factory()->cure()->create()->can('openDeliberation', $year));
        $this->assertFalse(User::factory()->catechiste()->create()->can('openDeliberation', $year));
    }

    public function test_only_cure_can_close_year(): void
    {
        $year = CatechesisYear::factory()->enDeliberation()->create();

        $this->assertTrue(User::factory()->cure()->create()->can('close', $year));
        $this->assertFalse(User::factory()->directeur()->create()->can('close', $year));
    }

    public function test_admin_cannot_view_results_or_deliberations(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertFalse($admin->can('viewAny', EnrollmentResult::class));
        $this->assertFalse($admin->can('viewAny', Deliberation::class));
    }
}
