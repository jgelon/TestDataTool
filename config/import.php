<?php

/*
|--------------------------------------------------------------------------
| Mass import of data objects
|--------------------------------------------------------------------------
*/

return [

    /* Largest CSV file that can be uploaded, in kilobytes. */
    'max_file_kb' => (int) env('IMPORT_MAX_FILE_KB', 5120),

    /* Most data rows in one CSV file. */
    'max_rows' => (int) env('IMPORT_MAX_ROWS', 10000),

    /* Rows handled per request while a CSV import runs (this is also the size of a progress step). */
    'chunk_size' => (int) env('IMPORT_CHUNK_SIZE', 100),

    /* Most objects in one request to the API. */
    'api_max_objects' => (int) env('IMPORT_API_MAX_OBJECTS', 1000),

    /* Run CSV imports on a queue worker instead of in the browser (needs `php artisan queue:work`, see docs/deployment.md). */
    'queue' => (bool) env('IMPORT_QUEUE', false),

    /* Seconds a queued import works before it queues itself again. */
    'job_seconds' => (int) env('IMPORT_JOB_SECONDS', 25),

    /* Minutes without progress after which a running import counts as stalled (shown on the administration page). */
    'stalled_minutes' => (int) env('IMPORT_STALLED_MINUTES', 5),

    /* Failed rows kept (with their messages) to show after a CSV import. The count of failed rows is always complete. */
    'max_kept_errors' => 200,

];
