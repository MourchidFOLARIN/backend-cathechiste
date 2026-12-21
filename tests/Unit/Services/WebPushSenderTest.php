<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPushSenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_sender_is_not_configured_without_vapid_keys(): void
    {
        config([
            'webpush.vapid.public_key' => null,
            'webpush.vapid.private_key' => null,
        ]);

        $this->assertFalse(app(WebPushSender::class)->isConfigured());
    }

    public function test_send_to_user_is_a_noop_without_vapid_keys(): void
    {
        config([
            'webpush.vapid.public_key' => null,
            'webpush.vapid.private_key' => null,
        ]);

        $user = User::factory()->create();

        app(WebPushSender::class)->sendToUser($user, ['title' => 'Test']);

        $this->assertSame(0, $user->pushSubscriptions()->count());
    }
}
