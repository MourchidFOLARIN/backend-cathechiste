<?php

namespace Tests\Feature\Enrollment;

use App\Models\Catechumen;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class EnrollmentTransferTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_second_active_enrollment_in_same_year_is_rejected(): void
    {
        $year = $this->openYear();
        $site = $this->parishSite();
        $classA = $this->makeClass($year, $site, 1, 'A');
        $classB = $this->makeClass($year, $site, 1, 'B');
        $catechumen = Catechumen::factory()->create();
        Enrollment::factory()->create([
            'catechumen_id' => $catechumen->id,
            'catechesis_class_id' => $classA->id,
            'catechesis_year_id' => $year->id,
        ]);

        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson('/api/enrollments', [
            'catechumen_id' => $catechumen->id,
            'catechesis_class_id' => $classB->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['catechumen_id']);
    }

    public function test_transfer_keeps_history_and_creates_new_active_enrollment(): void
    {
        $year = $this->openYear();
        $parish = $this->parishSite();
        $station = $this->stationSite();
        $from = $this->makeClass($year, $parish, 1, 'Paroisse 1');
        $to = $this->makeClass($year, $station, 1, 'Station 1');
        $catechumen = Catechumen::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'catechumen_id' => $catechumen->id,
            'catechesis_class_id' => $from->id,
            'catechesis_year_id' => $year->id,
            'frozen_min_average' => 10,
        ]);

        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson("/api/enrollments/{$enrollment->id}/transfer", [
            'catechesis_class_id' => $to->id,
            'reason' => 'Déménagement de la famille',
        ])->assertCreated()
            ->assertJsonPath('data.catechesis_class_id', $to->id)
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'status' => 'transferred',
        ]);
        $this->assertSame(1, Enrollment::query()->where('catechumen_id', $catechumen->id)->where('status', 'active')->count());
        $this->assertSame(2, Enrollment::query()->where('catechumen_id', $catechumen->id)->count());
    }

    public function test_transfer_requires_reason(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $other = $this->makeClass($year, $this->stationSite(), 1, 'Autre');
        $enrollment = Enrollment::factory()->create([
            'catechumen_id' => Catechumen::factory()->create()->id,
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $year->id,
        ]);

        Sanctum::actingAs(User::factory()->cure()->create());

        $this->postJson("/api/enrollments/{$enrollment->id}/transfer", [
            'catechesis_class_id' => $other->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_catechumen_cannot_transfer_enrollment(): void
    {
        $year = $this->openYear();
        $class = $this->makeClass($year, $this->parishSite());
        $other = $this->makeClass($year, $this->stationSite(), 1, 'Autre');
        $user = User::factory()->catechumene()->create();
        $catechumen = Catechumen::factory()->create(['user_id' => $user->id]);
        $enrollment = Enrollment::factory()->create([
            'catechumen_id' => $catechumen->id,
            'catechesis_class_id' => $class->id,
            'catechesis_year_id' => $year->id,
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/enrollments/{$enrollment->id}/transfer", [
            'catechesis_class_id' => $other->id,
            'reason' => 'Je veux changer',
        ])->assertForbidden();
    }
}
