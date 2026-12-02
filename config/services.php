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

    'sdp' => [
        'base_url' => env('SDP_BASE_URL'),
        'token' => env('SDP_TOKEN'),
    ],

    'sdp_pusat' => [
        'api_url' => env('SDP_PUSAT_API_URL', 'http://10.1.1.251/sdp_pusat/api'),
        'username' => env('SDP_PUSAT_API_USER'),
        'password' => env('SDP_PUSAT_API_PASS'),
        'auto_sync_interval_minutes' => (int) env('SDP_PUSAT_AUTO_SYNC_INTERVAL', 30),
        'max_catchup_days' => (int) env('SDP_PUSAT_MAX_CATCHUP_DAYS', 60),
    ],

];
