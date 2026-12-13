<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Advertising
    |--------------------------------------------------------------------------
    |
    | Set ADSENSE_CLIENT (ca-pub-xxxxxxxx) and a slot id per placement to serve
    | real Google AdSense units. Without a client id, labelled placeholders are
    | shown when `show_placeholders` is on (handy while designing), else nothing.
    |
    */

    // Publisher id. Outside local, an empty or missing ADSENSE_CLIENT falls back to the
    // site's own AdSense account, so ads.txt and the AdSense script work on every domain.
    'adsense_client' => env('ADSENSE_CLIENT') ?: (env('APP_ENV') === 'local' ? null : 'ca-pub-7926434715395641'),

    'show_placeholders' => (bool) env('ADS_SHOW_PLACEHOLDERS', env('APP_ENV') === 'local'),

    // One display ad unit id used by every placement that has no slot id of its own,
    // so a single ad unit in AdSense is enough to fill all placements.
    'default_slot' => env('ADSENSE_SLOT_DEFAULT'),

    // Placement name => [AdSense slot id, height reserved in px (prevents layout shift)]
    'slots' => [
        'leaderboard' => ['id' => env('ADSENSE_SLOT_LEADERBOARD'), 'height' => 90],
        'in-feed' => ['id' => env('ADSENSE_SLOT_IN_FEED'), 'height' => 120],
        'sidebar' => ['id' => env('ADSENSE_SLOT_SIDEBAR'), 'height' => 600],
        'in-article' => ['id' => env('ADSENSE_SLOT_IN_ARTICLE'), 'height' => 250],
        'rectangle' => ['id' => env('ADSENSE_SLOT_RECTANGLE'), 'height' => 250],
        'footer' => ['id' => env('ADSENSE_SLOT_FOOTER'), 'height' => 90],
    ],

    // Extra ads.txt lines for other ad networks, e.g. "adnetwork.com, 12345, RESELLER, abc123".
    'ads_txt_extra' => array_filter(array_map('trim', explode(';', (string) env('ADS_TXT_EXTRA', '')))),

    // Show an in-feed ad after every N job cards on listing pages.
    'in_feed_every' => 6,

];
