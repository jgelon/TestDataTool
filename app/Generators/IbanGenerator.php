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
            'IBAN' => $this->iban($settings['country'] ?? 'NL'),
        ];
    }

    /**
     * Account number layout per country, after the country code and check digits:
     * `a` is a random letter, `n` a digit and `c` a digit or letter. Only the IBAN
     * check digits are calculated, not the national check of a bank (so the number
     * passes IBAN validation but is not a real account).
     *
     * This does not use Faker: that is a development dependency, which the production
     * image does not have.
     *
     * @var array<string, string>
     */
    private const FORMATS = [
        'BE' => 'nnnnnnnnnnnn',
        'DE' => 'nnnnnnnnnnnnnnnnnn',
        'ES' => 'nnnnnnnnnnnnnnnnnnnn',
        'FR' => 'nnnnnnnnnncccccccccccnn',
        'GB' => 'aaaannnnnnnnnnnnnn',
        'NL' => 'aaaannnnnnnnnn',
    ];

    private function iban(string $country): string
    {
        $country = strtoupper($country);
        $format = self::FORMATS[$country] ?? self::FORMATS['NL'];
        $country = isset(self::FORMATS[$country]) ? $country : 'NL';

        $account = '';

        foreach (str_split($format) as $kind) {
            $account .= match ($kind) {
                'a' => chr(random_int(ord('A'), ord('Z'))),
                'n' => (string) random_int(0, 9),
                default => random_int(0, 1) === 0
                    ? (string) random_int(0, 9)
                    : chr(random_int(ord('A'), ord('Z'))),
            };
        }

        return $country.$this->checkDigits($country, $account).$account;
    }

    /**
     * The two check digits of an IBAN (ISO 13616, mod 97-10).
     */
    private function checkDigits(string $country, string $account): string
    {
        // Move the country and "00" to the back and turn letters into numbers (A = 10 ... Z = 35).
        $digits = '';

        foreach (str_split($account.$country.'00') as $character) {
            $digits .= ctype_alpha($character) ? (string) (ord($character) - ord('A') + 10) : $character;
        }

        $remainder = 0;

        foreach (str_split($digits) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }

        return str_pad((string) (98 - $remainder), 2, '0', STR_PAD_LEFT);
    }
}
