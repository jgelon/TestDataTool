<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Extra person themes
    |--------------------------------------------------------------------------
    |
    | The person generator offers every *.json file in resources/person-themes. Point this at another
    | directory to add your own themes (or replace a built-in one with the same file name) without
    | touching the application, for instance a mounted volume in Docker. See docs/development.md.
    |
    */
    'person_themes_path' => env('PERSON_THEMES_PATH'),

];
