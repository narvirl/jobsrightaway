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

    /*
    | Which network fills the placements: "adsense" or "adsterra". Outside
    | local and testing it defaults to "adsterra" while AdSense reviews the
    | site; set ADS_PROVIDER=adsense once AdSense approves it. The AdSense
    | script and meta tag stay in the page either way, so the review and
    | Auto ads carry on; only the placements switch network.
    */
    'provider' => env('ADS_PROVIDER') ?: (in_array(env('APP_ENV'), ['local', 'testing'], true) ? 'adsense' : 'adsterra'),

    'adsterra' => [
        // The script src of Adsterra's banner code with the banner key replaced by {key},
        // e.g. https://bicea.org/22/{key} or https://www.highperformanceformat.com/{key}/invoke.js.
        'script_url' => env('ADSTERRA_SCRIPT_URL') ?: 'https://bicea.org/22/{key}',

        // Banner key per size, from the "key" in each banner's code. The defaults are the site's own
        // Adsterra banners (keys are public: they appear in every page's ad code).
        'keys' => [
            '728x90' => env('ADSTERRA_KEY_728X90') ?: 'bda9a7184bb3fb2bd3c6f3bf17b68001',
            '468x60' => env('ADSTERRA_KEY_468X60'),
            '320x50' => env('ADSTERRA_KEY_320X50') ?: '68a93f87868a069e004ecc80a18b5496',
            '300x250' => env('ADSTERRA_KEY_300X250') ?: '8a3d72e0ba296f85ce3c975265390aa5',
            '160x600' => env('ADSTERRA_KEY_160X600'),
            '160x300' => env('ADSTERRA_KEY_160X300'),
        ],

        // Native Banner: a responsive row of ad cards. Adsterra fills one container per page, so it
        // appears at most once per page (the first <x-native-ad> rendered).
        'native' => [
            'key' => env('ADSTERRA_NATIVE_KEY') ?: '1920657d555777463fee810e0382c29e',
            'script_url' => env('ADSTERRA_NATIVE_SCRIPT_URL') ?: 'https://bicea.org/21/{key}',
        ],

        // Direct Link (Smartlink) URL from Adsterra. When a visitor clicks an "apply on the employer's site"
        // link, the employer opens in a new tab as usual and the tab they left loads this ad, at most once
        // per visitor per 24 hours. ADSTERRA_APPLY_LINK overrides it.
        'apply_link' => env('ADSTERRA_APPLY_LINK') ?: 'https://asiafilm.org/4/a1517645455725808dfabdac334eba47',

        // Placement => sizes to try on wide (md and up) and narrow screens; the first size with a key wins,
        // so one 300x250 banner alone is enough to fill every placement.
        'placements' => [
            'leaderboard' => ['desktop' => ['728x90', '468x60', '300x250'], 'mobile' => ['320x50', '300x250']],
            'footer' => ['desktop' => ['728x90', '468x60', '300x250'], 'mobile' => ['320x50', '300x250']],
            'in-feed' => ['desktop' => ['728x90', '468x60', '300x250'], 'mobile' => ['320x50', '300x250']],
            'sidebar' => ['desktop' => ['160x600', '300x250', '160x300'], 'mobile' => ['300x250', '320x50']],
            'in-article' => ['desktop' => ['300x250', '468x60'], 'mobile' => ['300x250', '320x50']],
            'rectangle' => ['desktop' => ['300x250', '160x300'], 'mobile' => ['300x250', '320x50']],
            // Sticky banner pinned to the bottom of phone screens; nothing on wider screens.
            'anchor' => ['mobile' => ['320x50']],
        ],
    ],

    // Show an in-feed ad after every N job cards on listing pages.
    'in_feed_every' => 4,

];
