<?php

/*
|--------------------------------------------------------------------------
| Rate limits
|--------------------------------------------------------------------------
|
| Requests allowed per minute. Limits "per user" are counted per signed-in user (for the
| API: per token owner), the API limit "per address" per IP address before the request is
| authenticated, so guessing tokens is limited too. A request over the limit gets a 429
| answer with a Retry-After header.
|
*/

return [
    // All API requests, per IP address.
    'api_per_minute' => (int) env('RATE_LIMIT_API', 60),

    // POST /api/v1/dataobjects/import, per user. Each request can hold many objects, so this is stricter.
    'api_import_per_minute' => (int) env('RATE_LIMIT_API_IMPORT', 6),

    // Uploading a CSV file for import, per user.
    'import_upload_per_minute' => (int) env('RATE_LIMIT_IMPORT_UPLOAD', 10),

    // Bulk delete and bulk claim of objects, per user.
    'bulk_per_minute' => (int) env('RATE_LIMIT_BULK', 20),

    // Hours after an "ask to unclaim" email before another one can be sent for the same claim. 0 turns the wait off.
    'release_request_cooldown_hours' => (int) env('CLAIM_RELEASE_REQUEST_COOLDOWN_HOURS', 24),
];
