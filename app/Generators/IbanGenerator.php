<?php

namespace App\Generators;

use App\Contracts\DataGenerator;

class IbanGenerator implements DataGenerator
{
    public function key(): string
    {
        return 'iban';
    }

    public function name(): string
    {
        return __('IBAN number');
    }

    public function settings(): array
    {
        return [
            'country' => [
                'label' => __('Country'),
                'options' => [
                    'BE' => __('Belgium (BE)'),
                    'DE' => __('Germany (DE)'),
                    'ES' => __('Spain (ES)'),
                    'FR' => __('France (FR)'),
                    'GB' => __('United Kingdom (GB)'),
                    'NL' => __('Netherlands (NL)'),
                ],
                'default' => 'NL',
            ],
        ];
    }

    public function generate(array $settings = []): array
    {
        return [
            'IBAN' => fake()->iban($settings['country'] ?? 'NL'),
        ];
    }
}
