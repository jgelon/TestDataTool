<?php

return [
    // The address of TestDataTool, for instance https://tdt.example.com
    'url' => env('TDT_URL'),

    // A personal access token (API tokens page in TestDataTool)
    'api_key' => env('TDT_API_KEY'),

    // Seconds before a request is given up
    'timeout' => (float) env('TDT_TIMEOUT', 30),
];
