<?php

namespace Tests\Feature\Notification;

use App\Models\Evaluation;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\EvaluationScheduled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\InteractsWithParish;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use InteractsWithParish;
    use RefreshDatabase;

    public function test_user_lists_unread_notifications_and_marks_them_read(): void
    {
        $user = User::factory()->catechiste()->create();
        $year = $this->openYear();
        $evaluation = Evaluation::factory()->create(['catechesis_year_id' => $year->id]);
        $user->notifyNow(new EvaluationScheduled($evaluation));
        Sanctum::actingAs($user);

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $id = $user->notifications()->first()->id;

        $this->postJson("/api/notifications/{$id}/read")
            ->assertOk()
            ->assertJsonPath('data.id', $id);

        $this->assertNotNull($user->fresh()->notifications()->first()->read_at);

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_mark_all_as_read(): void
    {
        $user = User::factory()->catechiste()->create();
        $year = $this->openYear();
        $evaluation = Evaluation::factory()->create(['catechesis_year_id' => $year->id]);
        $user->notifyNow(new EvaluationScheduled($evaluation));
        $user->notifyNow(new EvaluationScheduled($evaluation, 'updated'));
        Sanctum::actingAs($user);

        $this->postJson('/api/notifications/read-all')->assertOk();

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_user_registers_and_deletes_push_subscription(): void
    {
        $user = User::factory()->catechiste()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/notifications/push-subscriptions', [
            'endpoint' => 'https://push.example.test/abc',
            'public_key' => 'public-key',
            'auth_token' => 'auth-token',
        ])->assertCreated();

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint' => 'https://push.example.test/abc',
        ]);

        $this->deleteJson('/api/notifications/push-subscriptions', [
            'endpoint' => 'https://push.example.test/abc',
        ])->assertOk();

        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_directeur_can_see_evaluation_notification_read_status(): void
    {
        $catechist = User::factory()->catechiste()->create();
        $year = $this->openYear();
        $evaluation = Evaluation::factory()->create(['catechesis_year_id' => $year->id]);
        $catechist->notifyNow(new EvaluationScheduled($evaluation));
        Sanctum::actingAs(User::factory()->directeur()->create());

        $this->getJson('/api/notifications/read-status?evaluation_id='.$evaluation->id)
            ->assertOk()
            ->assertJsonPath('data.0.user_id', $catechist->id);
    }
}
