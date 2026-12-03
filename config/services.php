<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'mux' => [
        'token_id'           => env('MUX_TOKEN_ID'),
        'token_secret'       => env('MUX_TOKEN_SECRET'),
        'signing_key_id'     => env('MUX_SIGNING_KEY_ID'),
        'signing_private_key' => env('MUX_SIGNING_PRIVATE_KEY'), // base64-encoded RSA PEM
        'legacy_signing'      => [
            'playback_ids' => explode(',', (string) env('MUX_LEGACY_PLAYBACK_IDS', '')),
            'key_id' => env('MUX_LEGACY_SIGNING_KEY_ID'),
            'private_key' => env('MUX_LEGACY_SIGNING_PRIVATE_KEY'),
        ],
        'webhook_secret'     => env('MUX_WEBHOOK_SECRET'),
        'ca_bundle'          => env('MUX_CA_BUNDLE'),
        'ssl_verify'         => env('MUX_SSL_VERIFY', true),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'zoom' => [
        'client_id' => env('ZOOM_CLIENT_ID'),
        'client_secret' => env('ZOOM_CLIENT_SECRET'),
        'account_id' => env('ZOOM_ACCOUNT_ID'),
        'user_id' => env('ZOOM_USER_ID', 'me'),
        'webhook_secret_token' => env('ZOOM_WEBHOOK_SECRET_TOKEN'),
        'base_url' => env('ZOOM_BASE_URL', 'https://api.zoom.us/v2'),
        'oauth_url' => env('ZOOM_OAUTH_URL', 'https://zoom.us/oauth/token'),
        'timezone' => env('ZOOM_TIMEZONE', 'Asia/Kolkata'),
    ],

    'sms' => [
        'test' => env('SMS_TEST', true),
        'test_otp' => env('SMS_TEST_OTP', '123456'),
    ],

];
