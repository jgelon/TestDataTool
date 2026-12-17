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
        $country = strtoupper((string) ($settings['country'] ?? 'NL'));
        $country = in_array($country, self::COUNTRIES, true) ? $country : 'NL';

        $account = match ($country) {
            // The 4-letter bank code of a real Dutch or British IBAN comes from the bank's BIC. TEST is not a bank.
            'NL' => 'TEST'.$this->digits(10),
            'GB' => 'TEST'.$this->digits(14),
            // Bank codes start with a clearing area digit 1 to 8; 0 is outside all of them.
            'DE' => '0'.$this->digits(17),
            'BE' => $this->belgian(),
            'FR' => $this->french(),
            'ES' => $this->spanish(),
        };

        return ['IBAN' => $country.$this->checkDigits($country, $account).$account];
    }

    /**
     * The countries this generator knows how to make a fictional number for.
     *
     * A generated number passes the check every IBAN validator does (the ISO 13616 check
     * digits), but can never belong to a real account:
     *
     *  - NL and GB use the bank code TEST, which is no bank.
     *  - DE uses a bank code starting with 0, outside the clearing areas 1 to 8 of the Bundesbank.
     *  - BE, FR and ES have national check digits in the account number that every real number
     *    satisfies. These are made wrong on purpose. A system that validates those national
     *    digits too will refuse the number, which is the price of being certain it is not real.
     *
     * This does not use Faker: that is a development dependency, which the production image
     * does not have.
     */
    private const COUNTRIES = ['BE', 'DE', 'ES', 'FR', 'GB', 'NL'];

    private function digits(int $length): string
    {
        $digits = '';

        for ($index = 0; $index < $length; $index++) {
            $digits .= random_int(0, 9);
        }

        return $digits;
    }

    /**
     * 3 digits bank, 7 digits account, 2 check digits: the number formed by the first ten
     * digits modulo 97 (97 when that is 0). Anything else is wrong.
     */
    private function belgian(): string
    {
        $base = $this->digits(10);
        $valid = (int) $base % 97 ?: 97;

        return $base.$this->wrongTwoDigits($valid);
    }

    /**
     * 5 digits bank, 5 digits branch, 11 characters account, 2 digits key (the RIB key,
     * 97 minus (89 bank + 15 branch + 3 account) modulo 97). The account is numeric here.
     */
    private function french(): string
    {
        $bank = $this->digits(5);
        $branch = $this->digits(5);
        $account = $this->digits(11);
        $valid = 97 - ((89 * (int) $bank + 15 * (int) $branch + 3 * (int) $account) % 97);

        return $bank.$branch.$account.$this->wrongTwoDigits($valid);
    }

    /**
     * 4 digits bank, 4 digits branch, 2 control digits, 10 digits account. The first control
     * digit covers bank and branch, the second the account (weights 1 2 4 8 5 10 9 7 3 6,
     * 11 minus the sum modulo 11, with 10 and 11 written as 1 and 0). The first is made wrong.
     */
    private function spanish(): string
    {
        $bankAndBranch = $this->digits(8);
        $account = $this->digits(10);
        $validFirst = $this->spanishControlDigit('00'.$bankAndBranch);
        $second = $this->spanishControlDigit($account);
        $first = ($validFirst + random_int(1, 9)) % 10;

        return $bankAndBranch.$first.$second.$account;
    }

    private function spanishControlDigit(string $digits): int
    {
        $weights = [1, 2, 4, 8, 5, 10, 9, 7, 3, 6];
        $sum = 0;

        foreach (str_split($digits) as $position => $digit) {
            $sum += (int) $digit * $weights[$position];
        }

        return match ($control = 11 - ($sum % 11)) {
            11 => 0,
            10 => 1,
            default => $control,
        };
    }

    /**
     * Two digits between 01 and 97 that are not $valid.
     */
    private function wrongTwoDigits(int $valid): string
    {
        do {
            $wrong = random_int(1, 97);
        } while ($wrong === $valid);

        return str_pad((string) $wrong, 2, '0', STR_PAD_LEFT);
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
