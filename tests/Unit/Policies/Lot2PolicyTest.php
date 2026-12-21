<?php

namespace Tests\Unit\Policies;

use App\Models\CatechesisSession;
use App\Models\Evaluation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class Lot2PolicyTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_catechist_can_create_session_but_not_evaluation(): void
    {
        $catechist = User::factory()->catechiste()->create();

        $this->assertTrue($catechist->can('create', CatechesisSession::class));
        $this->assertFalse($catechist->can('create', Evaluation::class));
    }

    public function test_directeur_can_create_evaluation_but_not_session(): void
    {
        $directeur = User::factory()->directeur()->create();

        $this->assertTrue($directeur->can('create', Evaluation::class));
        $this->assertFalse($directeur->can('create', CatechesisSession::class));
    }

    public function test_admin_can_create_evaluation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->can('create', Evaluation::class));
        $this->assertFalse($admin->can('viewAny', CatechesisSession::class));
    }

    public function test_catechumen_cannot_create_session(): void
    {
        $catechumen = User::factory()->catechumene()->create();

        $this->assertFalse($catechumen->can('create', CatechesisSession::class));
        $this->assertTrue($catechumen->can('viewAny', CatechesisSession::class));
    }
}
