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
        // Jooble allows 100 requests a day per key; stay under it together with jobscraper.jooble_max_calls.
        'daily_limit' => (int) env('JOOBLE_DAILY_LIMIT', 60),
        'cache_minutes' => (int) env('JOOBLE_CACHE_MINUTES', 360),
    ],

    'careerjet' => [
        // Publisher API key from https://www.careerjet.com/partners/ — the Careerjet box stays hidden without it.
        'key' => env('CAREERJET_API_KEY'),
        // Default Careerjet site (en_IN, en_AE, en_GB ...). A searched place picks its own country's site.
        'locale' => env('CAREERJET_LOCALE', 'en_IN'),
        'keywords' => env('CAREERJET_DEFAULT_KEYWORDS', 'software developer'),
        'location' => env('CAREERJET_DEFAULT_LOCATION', 'India'),
        'cache_minutes' => (int) env('CAREERJET_CACHE_MINUTES', 360),
    ],

    'google_analytics' => [
        // GA4 web stream measurement id (G-XXXXXXXXXX). The tag and its events load only when this is set.
        'measurement_id' => env('GA_MEASUREMENT_ID'),
        // Google Tag Manager container id (GTM-XXXXXXX). When set it replaces the gtag snippet above:
        // add the GA4 Google tag inside GTM, and the site's events arrive in GTM's dataLayer.
        'tag_manager_id' => env('GTM_CONTAINER_ID'),
        // Numeric GA4 property id, for the reports on the admin analytics page.
        'property_id' => env('GA_PROPERTY_ID'),
        // Absolute path to the service account's JSON key, kept outside the repository and public_html.
        'credentials' => env('GA_CREDENTIALS_PATH'),
        // OAuth web client from Google Cloud, so an admin can click "Connect Google Analytics" and sign in with
        // their own Google account instead of using a service account. Redirect URI: <admin URL>/google-analytics/callback.
        'oauth_client_id' => env('GA_OAUTH_CLIENT_ID'),
        'oauth_client_secret' => env('GA_OAUTH_CLIENT_SECRET'),
        'cache_minutes' => (int) env('GA_CACHE_MINUTES', 60),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
