<?php

namespace App\Generators;

use App\Contracts\DataGenerator;
use App\Support\PersonThemes;

/**
 * A fictional person with a name and a matching email address, in a theme. The themes are JSON files
 * (see PersonThemes and docs/development.md), so adding one, or adding names to one, needs no code.
 * Faker is not used: it is a development dependency, which the production image does not have.
 * Addresses only use domains that are reserved for examples (.example, example.com), so no mail
 * ever reaches a real person.
 */
class PersonGenerator implements DataGenerator
{
    public function __construct(private readonly PersonThemes $themes) {}

    public function key(): string
    {
        return 'person';
    }

    public function name(): string
    {
        return __('Person (name and email)');
    }

    public function settings(): array
    {
        return [
            'theme' => [
                'label' => __('Theme'),
                'options' => array_map(fn (array $theme): string => __($theme['label']), $this->themes->all()),
                'default' => $this->themes->defaultKey(),
            ],
        ];
    }

    public function generate(array $settings = []): array
    {
        $person = $this->themes->person((string) ($settings['theme'] ?? $this->themes->defaultKey()));

        return [
            __('Name') => $person['name'],
            __('Email') => $person['email'],
        ];
    }
}
