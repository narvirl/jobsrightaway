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

    'jooble' => [
        // Partner API key from https://jooble.org/affiliate/ — sponsored jobs stay hidden without it.
        'key' => env('JOOBLE_API_KEY'),
        // Site the key was issued for: keys from jooble.org/api/about only work on jooble.org,
        // a country site (e.g. in.jooble.org) answers them with 403. jobscraper.py uses jooble.org too.
        'host' => env('JOOBLE_HOST', 'jooble.org'),
        'keywords' => env('JOOBLE_DEFAULT_KEYWORDS', 'software developer'),
        'location' => env('JOOBLE_DEFAULT_LOCATION', 'India'),
        // Jooble allows 100 requests a day per key; stay under it.
        'daily_limit' => (int) env('JOOBLE_DAILY_LIMIT', 90),
        'cache_minutes' => (int) env('JOOBLE_CACHE_MINUTES', 360),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
