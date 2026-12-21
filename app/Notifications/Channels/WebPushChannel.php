<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\WebPushSender;
use Illuminate\Notifications\Notification;

class WebPushChannel
{
    public function __construct(private WebPushSender $webPushSender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! method_exists($notification, 'toWebPush')) {
            return;
        }

        $this->webPushSender->sendToUser($notifiable, $notification->toWebPush($notifiable));
    }
}
