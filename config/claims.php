<?php

return [

    /*
    |--------------------------------------------------------------------------
    | How "Ask to unclaim" reaches the person who claimed an object
    |--------------------------------------------------------------------------
    |
    | mail   - TestDataTool sends the email itself, through the configured mailer (MAIL_*).
    | mailto - The button opens the user's own mail program with the message filled in.
    | auto   - mail when a real mailer is configured (anything but log, array and null),
    |          otherwise mailto.
    |
    */
    'release_request_channel' => env('CLAIM_RELEASE_REQUEST_CHANNEL', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | Claim expiry
    |--------------------------------------------------------------------------
    |
    | Claims older than this many hours are released. 0 keeps claims until
    | somebody releases them.
    |
    */
    'expiry_hours' => (int) env('CLAIM_EXPIRY_HOURS', 0),

];
