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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'nickname' => [
        // API cek nickname in-game: https://github.com/ihsangan/valid
        'base_url' => env('NICKNAME_API_BASE_URL', 'https://api.isan.eu.org/nickname'),
        'timeout' => (int) env('NICKNAME_API_TIMEOUT', 10),
    ],

    'midtrans' => [
        // Dapatkan key di dashboard Midtrans (mode Sandbox/Production).
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        // Opsional: override endpoint untuk pengujian atau proxy internal.
        'snap_base_url' => env('MIDTRANS_SNAP_BASE_URL'),
        'api_base_url' => env('MIDTRANS_API_BASE_URL'),
    ],

];
