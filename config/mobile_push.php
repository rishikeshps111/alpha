<?php
return [
    // This directory must deny all web requests. The server key is never sent to the app.
    'credentials_path' => env('FCM_CREDENTIALS_PATH', storage_path('app/private/firebase/service-account.json')),
    'channel_id' => 'alpha_notifications',
    'batch_size' => 100,
];
