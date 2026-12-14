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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'firebase' => [
        'service_account_json' => env('FIREBASE_SERVICE_ACCOUNT_JSON'),
    ],

    // Reads the details on birth certificates uploaded on the student form.
    // Without a key staff type them.
    // Use a key from a project with billing: Google may review and reuse what is sent on the free tier.
    // Flash rather than Flash-Lite: Flash-Lite misreads handwritten Bangla digits.
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        // The fallback: used when no model is chosen on Settings / AI Model Settings, or when the chosen one fails.
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash'),

        // The models that can be chosen there. Each was checked with the scan's request (an image or PDF and a responseSchema)
        // on 10 Dec 2026. "daily" is roughly how many free requests a day Google allowed then; it is not guaranteed.
        'models' => [
            'gemini-3.5-flash' => ['label' => 'Gemini 3.5 Flash', 'daily' => 20, 'note' => 'Most accurate, also with handwritten Bangla digits.'],
            'gemini-3.5-flash-lite' => ['label' => 'Gemini 3.5 Flash-Lite', 'daily' => 500, 'note' => 'Fast. Can misread handwritten Bangla digits.'],
            'gemini-3.1-flash-lite' => ['label' => 'Gemini 3.1 Flash-Lite', 'daily' => 500, 'note' => 'Older Flash-Lite. Can misread handwritten Bangla digits.'],
            'gemma-4-31b-it' => ['label' => 'Gemma 4 31B', 'daily' => 14400, 'note' => 'Large daily limit. Often busy at peak times; not yet checked on handwritten Bangla.'],
            'gemma-4-26b-a4b-it' => ['label' => 'Gemma 4 26B', 'daily' => 14400, 'note' => 'Faster Gemma. Often busy at peak times; not yet checked on handwritten Bangla.'],
        ],
    ],

];
