<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Whose X-Forwarded-* headers are believed: a comma-separated list of IP
    | addresses or CIDR ranges of your reverse proxy. PRIVATE_SUBNETS stands for
    | all private and loopback addresses, * trusts whoever connects.
    |
    */

    'proxies' => env('TRUSTED_PROXIES', 'PRIVATE_SUBNETS'),

];
