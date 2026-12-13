<?php

/*
|--------------------------------------------------------------------------
| Audit trail
|--------------------------------------------------------------------------
|
| Every audit line is stored in the database and shown under Administration.
| It can also be copied to a log channel, so a log platform such as Graylog or
| Datadog can collect it. Each line becomes one JSON object.
|
*/

return [

    /*
    | Name of a channel from config/logging.php to copy audit lines to. Leave empty
    | to not copy them. Ready to use: "audit_stdout" (container output) and
    | "audit_file" (storage/logs/audit-<date>.log). Any other channel works too.
    */
    'log_channel' => env('AUDIT_LOG_CHANNEL'),

    /*
    | Whether the copy contains the old and new values of changes. When false only
    | the names of the changed fields are sent: values (masked ones too) stay in the
    | application. This does not affect the audit page.
    */
    'log_values' => (bool) env('AUDIT_LOG_VALUES', true),

];
