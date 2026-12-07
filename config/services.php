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


    // WhatsApp Business (Cloud) API for order / inquiry notifications (requirements 13.4).
    'whatsapp' => [
        'token' => env('WHATSAPP_API_TOKEN'),
    ],

    // Server-side conversions (requirements 10.2): Meta Conversions API and GA4 Measurement Protocol.
    'meta_capi' => [
        'token' => env('META_CAPI_TOKEN'),
    ],
    'ga4_mp' => [
        'secret' => env('GA4_API_SECRET'),
    ],

    // "Sign in with Google" on the admin login page. Only emails that already have an
    // active admin account can sign in. Add {APP_URL}/auth/google/callback to the
    // OAuth client's "Authorised redirect URIs" in Google Cloud Console.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

];
