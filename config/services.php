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

    'iotech' => [
        'merchant_id' => env('IOTECH_MERCHANT_ID'),
        'api_key' => env('IOTECH_API_KEY'),
        'secret_key' => env('IOTECH_SECRET_KEY'),
        'base_url' => env('IOTECH_API_URL', 'https://api.iotech.co.ke/v1'),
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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
    ],

    'whatsapp' => [
        'bot_url' => env('WHATSAPP_BOT_URL', 'http://127.0.0.1:3001'),
        'admin_number' => env('ADMIN_WHATSAPP_NUMBER', '256763206676'),
    ],

    'whoisxml' => [
        'key' => env('WHOISXML_API_KEY'),
    ],

    'cloudflare' => [
        'api_token' => env('CLOUDFLARE_API_TOKEN'),
        'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
        'default_server_ip' => env('CLOUDFLARE_DEFAULT_SERVER_IP'),
        'custom_nameservers' => env('CLOUDFLARE_CUSTOM_NAMESERVERS'),
    ],
];
