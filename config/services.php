<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    // Values read from the OnlyFans website. They can change when the site is updated.
    'onlyfans' => [
        'base_url' => env('ONLYFANS_BASE_URL', 'https://onlyfans.com'),

        // Seconds a request waits for an answer. It must stay below the timeout of the job.
        'timeout' => (int) env('ONLYFANS_TIMEOUT', 5),

        // Which handler reads the answers: "fixed", or "broken" to reproduce the incident.
        'handler' => env('PROFILE_HANDLER', 'fixed'),

        'app_token' => '33d57ade8c02dbc5a333db99ff9ae26a',
        'sign' => [
            'secret' => 'oSIxoXh1GzAwcIghMnXUtvhOGUf30Qse',
            'prefix' => '69750',
            'suffix' => '6b22cb2d',
            'positions' => [26, 0, 11, 21, 17, 27, 15, 24, 6, 2, 26, 4, 13, 10, 25, 28, 36, 34, 9, 26, 3, 5, 21, 26, 9, 21, 7, 18, 39, 5, 8, 24],
            'offset' => -556,
        ],
    ],

];
