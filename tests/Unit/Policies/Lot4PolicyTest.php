<?php

namespace Tests\Unit\Policies;

use App\Models\User;
use App\Policies\DashboardPolicy;
use App\Policies\ReportPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithLot3;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class Lot4PolicyTest extends TestCase
{
    use InteractsWithLot3;
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_dashboard_policy_matches_each_role(): void
    {
        $policy = app(DashboardPolicy::class);

        $this->assertTrue($policy->viewCure(User::factory()->cure()->create()));
        $this->assertFalse($policy->viewCure(User::factory()->directeur()->create()));
        $this->assertTrue($policy->viewResponsableLocal(User::factory()->responsableLocal()->create()));
        $this->assertTrue($policy->viewCatechiste(User::factory()->catechiste()->create()));
        $this->assertTrue($policy->viewDirecteur(User::factory()->directeur()->create()));
        $this->assertFalse($policy->viewAny(User::factory()->catechumene()->create()));
        $this->assertFalse($policy->viewAny(User::factory()->admin()->create()));
    }

    public function test_report_policy_allows_owner_and_refuses_foreign_catechist(): void
    {
        $context = $this->lot3Context();
        $policy = app(ReportPolicy::class);
        $context['enrollment']->load('catechumen');

        $this->assertTrue($policy->viewBulletin($context['catechist'], $context['enrollment']));
        $this->assertTrue($policy->viewBulletin($context['enrollment']->catechumen->user, $context['enrollment']));
        $this->assertFalse($policy->viewBulletin(User::factory()->catechiste()->create(), $context['enrollment']));
        $this->assertFalse($policy->viewAny(User::factory()->catechumene()->create()));
        $this->assertTrue($policy->viewAny(User::factory()->cure()->create()));
    }
}
