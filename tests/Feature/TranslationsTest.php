<?php

it('has a Dutch translation for every text that views wrap in __()', function () {
    $translations = json_decode(file_get_contents(lang_path('nl.json')), true, flags: JSON_THROW_ON_ERROR);
    $missing = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))) as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file->getPathname()), $matches);

        foreach ($matches[1] as $key) {
            $key = str_replace("\\'", "'", $key);

            // Dotted lowercase keys are PHP language file keys, not texts.
            if (! array_key_exists($key, $translations) && ! preg_match('/^[a-z_.]+$/', $key)) {
                $missing[$key] = basename($file->getPathname());
            }
        }
    }

    expect($missing)->toBe([]);
});

it('does not leave visible text on the welcome page outside the translation files', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('A practical workspace for QA teams');

    $this->withSession(['locale' => 'nl'])->get(route('home'))
        ->assertOk()
        ->assertSee('Een praktische werkomgeving voor QA-teams')
        ->assertDontSee('A practical workspace for QA teams');
});
