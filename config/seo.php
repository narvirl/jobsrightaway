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

    // Public contact address shown in structured data, on the contact page and in the footer.
    // Buy Me a Coffee page (https://buymeacoffee.com/...). The footer and About page show a button when set.
    'coffee_url' => env('BUY_ME_A_COFFEE_URL') ?: 'https://buymeacoffee.com/narvirsinh',

    'contact_email' => env('SEO_CONTACT_EMAIL', 'support@jobsrightaway.com'),

    // Public phone number and postal address for Organization structured data. Left empty
    // until there is one to publish: a wrong or made-up value is worse than none.
    'contact_phone' => env('SEO_CONTACT_PHONE'),

    /*
    | How crawlers may use the content, as a robots.txt Content-Signal line (contentsignals.org):
    | search = search indexing, ai-input = quoting pages in AI answers, ai-train = model training.
    | The site already welcomes AI crawlers by name, so all three are allowed.
    */
    'content_signal' => env('SEO_CONTENT_SIGNAL', 'search=yes, ai-input=yes, ai-train=yes'),

    // Default 1200x630 share image and square logo, relative to public/.
    'og_image' => 'images/og-default.png',
    'logo' => 'images/logo.png',

    // When the static pages last changed in a meaningful way (sitemap lastmod).
    'pages_updated' => [
        'about' => '2026-12-14',
        'contact' => '2026-12-16',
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
