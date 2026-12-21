<?php

namespace Tests\Feature\Result;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class ResultCalculationTest extends TestCase
{
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_results_follow_frozen_thresholds_and_admit_when_both_are_met(): void
    {
        $context = $this->lot3Context(score: 14);
        $context['enrollment']->forceFill([
            'frozen_min_average' => 10,
            'frozen_min_attendance_rate' => 75,
        ])->save();
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->getJson('/api/results?enrollment_id='.$context['enrollment']->id)
            ->assertOk()
            ->assertJsonPath('data.0.weighted_average', '14.00')
            ->assertJsonPath('data.0.attendance_rate', '100.00')
            ->assertJsonPath('data.0.decision_automatique', 'admis');
    }

    public function test_results_refuse_when_frozen_average_is_below_threshold(): void
    {
        $context = $this->lot3Context(score: 8);
        $context['enrollment']->forceFill(['frozen_min_average' => 10])->save();
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->getJson('/api/results/'.$context['enrollment']->id)
            ->assertOk()
            ->assertJsonPath('data.decision_automatique', 'refuse')
            ->assertJsonPath('data.weighted_average', '8.00');
    }

    public function test_later_threshold_change_does_not_alter_frozen_enrollment_decision(): void
    {
        $context = $this->lot3Context(score: 11);
        $context['enrollment']->forceFill(['frozen_min_average' => 10])->save();
        $context['year']->levelSettings()->update(['min_average' => 15]);
        Sanctum::actingAs(User::factory()->cure()->create());

        $this->getJson('/api/results/'.$context['enrollment']->id)
            ->assertOk()
            ->assertJsonPath('data.decision_automatique', 'admis')
            ->assertJsonPath('data.detail.min_average', 10);
    }

    public function test_catechist_cannot_recalculate_results(): void
    {
        $context = $this->lot3Context();
        Sanctum::actingAs($context['catechist']);

        $this->postJson('/api/results/recalculate', [
            'enrollment_id' => $context['enrollment']->id,
        ])->assertForbidden();
    }

    public function test_unauthenticated_results_request_returns_401(): void
    {
        $this->getJson('/api/results')->assertUnauthorized();
    }
}
