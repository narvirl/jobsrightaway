<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Brand
    |--------------------------------------------------------------------------
    |
    | The name used in titles, Open Graph tags and structured data. It does
    | not depend on APP_NAME so a stray "Laravel" never reaches Google.
    |
    */

    'name' => env('SEO_SITE_NAME', 'JobsRightAway'),

    'alternate_name' => 'Jobs Right Away',

    'tagline' => 'Fresh tech jobs, updated daily',

    // Official social profiles for Organization "sameAs". SEO_SAME_AS (comma separated) replaces the default.
    'same_as' => array_values(array_filter(explode(',', (string) env('SEO_SAME_AS', 'https://www.linkedin.com/company/jobs-right-away/')))),

    // Public contact address shown in structured data. TODO: confirm the mailbox exists before setting it.
    'contact_email' => env('SEO_CONTACT_EMAIL'),

    // Default 1200x630 share image and square logo, relative to public/.
    'og_image' => 'images/og-default.png',
    'logo' => 'images/logo.png',

    // When the static pages last changed in a meaningful way (sitemap lastmod).
    'pages_updated' => [
        'about' => '2026-12-14',
        'privacy' => '2026-12-11',
        'terms' => '2026-12-11',
        'employer.create' => '2026-12-14',
    ],

    /*
    |--------------------------------------------------------------------------
    | IndexNow
    |--------------------------------------------------------------------------
    |
    | Bing, Yandex, Seznam, Naver and others pick up changed URLs from one ping.
    | The key is public by design: it is served at /{key}.txt so the search
    | engines can check we own the host. It is not a secret.
    |
    */

    'indexnow' => [
        'key' => env('INDEXNOW_KEY', '526b6e898fa158f1c2768aee4e02470e'),
        'endpoint' => env('INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow'),
        'enabled' => (bool) env('INDEXNOW_ENABLED', true),
    ],

];
