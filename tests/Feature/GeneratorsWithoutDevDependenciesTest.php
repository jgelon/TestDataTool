<?php

use App\Generators\IbanGenerator;
use App\Generators\PersonGenerator;

it('does not use Faker in application code, because production installs without dev dependencies', function () {
    $offenders = collect(File::allFiles(app_path()))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'php')
        ->filter(fn (SplFileInfo $file): bool => preg_match('/\bfake\s*\(|Faker\\\\/', file_get_contents($file->getPathname())) === 1)
        ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

it('generates IBANs with the right length and a valid check number for every offered country', function () {
    $lengths = ['BE' => 16, 'DE' => 22, 'ES' => 24, 'FR' => 27, 'GB' => 22, 'NL' => 18];
    $generator = new IbanGenerator;

    expect(array_keys($generator->settings()['country']['options']))->toEqualCanonicalizing(array_keys($lengths));

    foreach ($lengths as $country => $length) {
        foreach (range(1, 25) as $attempt) {
            $iban = $generator->generate(['country' => $country])['IBAN'];

            expect($iban)->toHaveLength($length)->toStartWith($country)->toMatch('/^[A-Z]{2}[0-9]{2}[A-Z0-9]+$/');

            // ISO 13616: move the first four characters to the back, letters become 10-35, the number mod 97 is 1.
            $digits = collect(str_split(substr($iban, 4).substr($iban, 0, 4)))
                ->map(fn (string $character): string => ctype_alpha($character) ? (string) (ord($character) - 55) : $character)
                ->implode('');
            $remainder = 0;
            foreach (str_split($digits) as $digit) {
                $remainder = ($remainder * 10 + (int) $digit) % 97;
            }

            expect($remainder)->toBe(1, "$iban fails the IBAN check");
        }
    }
});

it('validates a known real IBAN with the same check, so the check itself is right', function () {
    $iban = 'NL91ABNA0417164300';
    $digits = collect(str_split(substr($iban, 4).substr($iban, 0, 4)))
        ->map(fn (string $character): string => ctype_alpha($character) ? (string) (ord($character) - 55) : $character)
        ->implode('');
    $remainder = 0;
    foreach (str_split($digits) as $digit) {
        $remainder = ($remainder * 10 + (int) $digit) % 97;
    }

    expect($remainder)->toBe(1);
});

it('generates a name and a safe example email address', function () {
    $person = (new PersonGenerator)->generate();

    expect(array_keys($person))->toBe(['Name', 'Email'])
        ->and($person['Name'])->not->toBeEmpty()
        ->and($person['Email'])->toBeEmail()->toMatch('/@example\.(com|org|net)$/');
});
