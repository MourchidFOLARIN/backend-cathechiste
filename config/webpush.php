<?php

return [
    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:noreply@paroisse.test'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],
];
