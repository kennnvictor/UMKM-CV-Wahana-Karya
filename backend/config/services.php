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

    'catalog_iq_ai' => [
        'url' => env('CATALOG_IQ_AI_URL'),
        'key' => env('CATALOG_IQ_AI_KEY'),
        'timeout' => (int) env('CATALOG_IQ_AI_TIMEOUT', 90),
        'connect_timeout' => (int) env('CATALOG_IQ_AI_CONNECT_TIMEOUT', 5),
        'rate_limit' => (int) env('CATALOG_IQ_CHATBOT_RATE_LIMIT', 10),
    ],

    'auth' => [
        'login_rate_limit' => (int) env('CATALOG_IQ_LOGIN_RATE_LIMIT', 5),
        'login_ip_rate_limit' => (int) env('CATALOG_IQ_LOGIN_IP_RATE_LIMIT', 30),
    ],

];
