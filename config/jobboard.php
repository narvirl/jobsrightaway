<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Employer job posts
    |--------------------------------------------------------------------------
    |
    | Posting is free for everyone. New and edited posts wait for an admin to
    | approve them in the admin panel unless auto-approval is switched on.
    |
    */

    'auto_approve_posts' => (bool) env('JOB_POSTS_AUTO_APPROVE', false),

    // Most open posts a single account can have at once (in review or live).
    'max_open_posts' => (int) env('JOB_POSTS_MAX_OPEN', 20),

];
