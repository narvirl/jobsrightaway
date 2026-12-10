<?php

return [
    'client_id' => env('LINKEDIN_CLIENT_ID'),
    'client_secret' => env('LINKEDIN_CLIENT_SECRET'),
    'redirect_uri' => env('LINKEDIN_REDIRECT_URI', '/linkedin/callback'),
    'access_token' => env('LINKEDIN_ACCESS_TOKEN'),
    'org_urn' => env('LINKEDIN_ORG_URN'), // e.g. urn:li:organization:12345
    'post_times' => ['09:00', '13:00', '18:30'], // IST — 3 posts/day
];
