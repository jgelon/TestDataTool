<?php

namespace App\Generators;

use App\Contracts\DataGenerator;

class PersonGenerator implements DataGenerator
{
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
        return [];
    }

    public function generate(array $settings = []): array
    {
        return [
            __('Name') => fake()->name(),
            __('Email') => fake()->safeEmail(),
        ];
    }
}
