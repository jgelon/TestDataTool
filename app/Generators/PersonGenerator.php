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
        $first = self::FIRST_NAMES[array_rand(self::FIRST_NAMES)];
        $last = self::LAST_NAMES[array_rand(self::LAST_NAMES)];

        return [
            __('Name') => $first.' '.$last,
            __('Email') => $this->email($first, $last),
        ];
    }

    /**
     * Names and addresses are picked from short lists, without Faker: that is a development
     * dependency, which the production image does not have. Addresses use the domains that are
     * reserved for examples, so no mail ever reaches a real person.
     */
    private const FIRST_NAMES = [
        'Anna', 'Bram', 'Carlijn', 'Daan', 'Emma', 'Finn', 'Gerrit', 'Hanna', 'Ilse', 'Jasper',
        'Kim', 'Lars', 'Mila', 'Noah', 'Olivia', 'Pieter', 'Quinten', 'Roos', 'Sanne', 'Thijs',
        'Usha', 'Vera', 'Wouter', 'Xander', 'Yara', 'Zoë', 'Avery', 'Jordan', 'Morgan', 'Sam',
    ];

    private const LAST_NAMES = [
        'de Vries', 'Jansen', 'van den Berg', 'Bakker', 'Visser', 'Smit', 'Meijer', 'de Boer', 'Mulder', 'de Groot',
        'Bos', 'Vos', 'Peters', 'Hendriks', 'van Dijk', 'Dekker', 'Brouwer', 'de Wit', 'Dijkstra', 'Smits',
        'de Graaf', 'van der Meer', 'Kok', 'Jacobs', 'Willems', 'van Leeuwen', 'Maas', 'Verhoeven', 'Koster', 'Prins',
    ];

    private const DOMAINS = ['example.com', 'example.org', 'example.net'];

    private function email(string $first, string $last): string
    {
        $local = strtolower(preg_replace('/[^a-z0-9]+/i', '.', $this->ascii($first.' '.$last)));

        return trim($local, '.').random_int(1, 99).'@'.self::DOMAINS[array_rand(self::DOMAINS)];
    }

    private function ascii(string $text): string
    {
        return strtr($text, ['ë' => 'e', 'é' => 'e', 'ï' => 'i', 'ö' => 'o', 'ü' => 'u']);
    }
}
